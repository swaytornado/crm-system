import { Routes, Route, Navigate } from 'react-router-dom';
import { useEffect } from 'react';
import { useAuthStore } from '@/stores/authStore';
import { useUIStore } from '@/stores/uiStore';
import Layout from '@/components/layout/Layout';
import ProtectedRoute from '@/components/auth/ProtectedRoute';
import LoginPage from '@/features/auth/pages/LoginPage';
import DashboardPage from '@/features/dashboard/pages/DashboardPage';
import CustomersListPage from '@/features/customers/pages/CustomersListPage';
import CustomerDetailPage from '@/features/customers/pages/CustomerDetailPage';
import CustomerCreatePage from '@/features/customers/pages/CustomerCreatePage';
import DealsPage from '@/features/deals/pages/DealsPage';
import TasksPage from '@/features/tasks/pages/TasksPage';
import ReportsPage from '@/features/reports/pages/ReportsPage';
import { DomainList } from '@/features/seo/components/DomainList';
import { DomainDetail } from '@/features/seo/components/DomainDetail';

function App() {
  const { isAuthenticated, checkAuth } = useAuthStore();
  const { initTheme } = useUIStore();

  useEffect(() => {
    // Check auth on mount
    checkAuth();
    initTheme();
  }, []);

  if (!isAuthenticated) {
    return (
      <Routes>
        <Route path="/login" element={<LoginPage />} />
        <Route path="*" element={<Navigate to="/login" replace />} />
      </Routes>
    );
  }

  return (
    <Routes>
      <Route path="/" element={<Layout />}>
        <Route index element={<DashboardPage />} />
        <Route path="customers">
          <Route index element={<CustomersListPage />} />
          <Route path="new" element={<CustomerCreatePage />} />
          <Route path=":id" element={<CustomerDetailPage />} />
        </Route>
        <Route path="deals" element={<DealsPage />} />
        <Route path="tasks" element={<TasksPage />} />
        <Route path="reports" element={<ReportsPage />} />
        <Route path="domains">
          <Route index element={<DomainList />} />
          <Route path=":id" element={<DomainDetail />} />
        </Route>
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  );
}

export default App;
