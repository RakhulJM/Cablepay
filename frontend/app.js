document.addEventListener('DOMContentLoaded', () => {
  const API_BASE_URL = 'http://localhost/cablepay/backend/api'; // Adjust if your local server URL is different

  const kpiActive = document.getElementById('kpi-active');
  const kpiUnpaid = document.getElementById('kpi-unpaid');
  const kpiDueSoon = document.getElementById('kpi-due-soon');
  const customerTableBody = document.querySelector('.customers tbody');

  async function fetchCustomers() {
    try {
      const response = await fetch(`${API_BASE_URL}/customers`);
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      const customers = await response.json();
      
      updateDashboard(customers);
      renderCustomerTable(customers);

    } catch (error) {
      console.error("Could not fetch customers:", error);
      customerTableBody.innerHTML = '<tr><td colspan="6" class="text-center py-4">Failed to load data. Is the backend running?</td></tr>';
    }
  }

  function updateDashboard(customers) {
    const activeCount = customers.filter(c => c.active).length;
    const unpaidCount = customers.filter(c => c.status === 'Unpaid' || c.status === 'Overdue').length;
    const dueSoonCount = customers.filter(c => c.status === 'DueSoon').length; // Assuming 'DueSoon' status exists

    kpiActive.textContent = activeCount;
    kpiUnpaid.textContent = unpaidCount;
    kpiDueSoon.textContent = dueSoonCount;
  }

  function renderCustomerTable(customers) {
    if (!customers || customers.length === 0) {
      customerTableBody.innerHTML = '<tr><td colspan="6" class="text-center py-4">No customers found.</td></tr>';
      return;
    }

    const rows = customers.map(customer => {
      const statusClasses = {
        'Paid': 'bg-green-100 text-green-800',
        'Unpaid': 'bg-yellow-100 text-yellow-800',
        'Overdue': 'bg-red-100 text-red-800',
      };
      const statusClass = statusClasses[customer.status] || 'bg-gray-100 text-gray-800';

      return `
        <tr class="hover:bg-gray-50 cursor-pointer">
          <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${customer.name}</td>
          <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${customer.phone}</td>
          <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${customer.plan}</td>
          <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${customer.due_date}</td>
          <td class="px-6 py-4 whitespace-nowrap text-sm">
            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${statusClass}">
              ${customer.status}
            </span>
          </td>
          <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${customer.last_payment}</td>
        </tr>
      `;
    }).join('');

    customerTableBody.innerHTML = rows;
  }

  // Initial fetch
  fetchCustomers();
});
