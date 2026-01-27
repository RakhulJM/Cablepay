<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

// Simple router based on path
$request_uri = explode('?', $_SERVER['REQUEST_URI'], 2);
$path = trim($request_uri[0], '/');
// This handles paths like /cablepay/backend/api/customers
$path_parts = explode('/', $path);
$api_path = implode('/', array_slice($path_parts, 2));


// --- Helper Function to Calculate Status ---
function get_customer_status($due_date_str) {
    $today = new DateTime();
    $due_date = new DateTime($due_date_str);
    $today->setTime(0, 0, 0); // Normalize to the start of the day
    $due_date->setTime(0, 0, 0); // Normalize

    if ($today > $due_date) {
        return 'Overdue';
    }
    
    $interval = $today->diff($due_date);
    $days_diff = (int)$interval->format('%r%a'); // %r gives sign

    if ($days_diff >= 0 && $days_diff <= 3) {
        return 'DueSoon';
    }

    return 'Paid';
}


// --- Dynamic Mock Data ---
$today = new DateTime();
$customers_template = [
  [
    'id' => 1, 
    'name' => 'Alice Johnson', 
    'phone' => '123-456-7890', 
    'plan' => 'Basic', 
    'due_date' => (clone $today)->modify('+10 days')->format('Y-m-d'), // Paid
    'last_payment' => (clone $today)->modify('-20 days')->format('Y-m-d'), 
    'active' => true
  ],
  [
    'id' => 2, 
    'name' => 'Bob Williams', 
    'phone' => '234-567-8901', 
    'plan' => 'Premium', 
    'due_date' => (clone $today)->modify('-2 days')->format('Y-m-d'), // Overdue
    'last_payment' => (clone $today)->modify('-32 days')->format('Y-m-d'), 
    'active' => true
  ],
  [
    'id' => 3, 
    'name' => 'Charlie Brown', 
    'phone' => '345-678-9012', 
    'plan' => 'Family Pack', 
    'due_date' => (clone $today)->modify('+2 days')->format('Y-m-d'), // DueSoon
    'last_payment' => (clone $today)->modify('-28 days')->format('Y-m-d'), 
    'active' => true
  ],
    [
    'id' => 4, 
    'name' => 'Diana Miller', 
    'phone' => '456-789-0123', 
    'plan' => 'Basic', 
    'due_date' => (clone $today)->format('Y-m-d'), // DueSoon (due today)
    'last_payment' => (clone $today)->modify('-30 days')->format('Y-m-d'), 
    'active' => false
  ]
];


switch ($api_path) {
    case 'api/customers':
        // Process customers to add dynamic status
        $processed_customers = array_map(function($customer) {
            $customer['status'] = get_customer_status($customer['due_date']);
            return $customer;
        }, $customers_template);

        echo json_encode($processed_customers);
        break;
    
    case 'api/notifications/send':
        echo json_encode(['sent' => true]);
        break;

    case 'api/reports/overdue':
        header('Content-Type: text/csv');
        // Filter for overdue customers before generating CSV
        $overdue_customers = array_filter($customers_template, function($customer) {
            return get_customer_status($customer['due_date']) === 'Overdue';
        });

        $output = fopen('php://output', 'w');
        fputcsv($output, ['name', 'phone', 'plan', 'status']);
        foreach ($overdue_customers as $customer) {
            fputcsv($output, [
                $customer['name'],
                $customer['phone'],
                $customer['plan'],
                'Overdue'
            ]);
        }
        fclose($output);
        break;
        
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Not Found', 'requested_path' => $api_path]);
        break;
}
