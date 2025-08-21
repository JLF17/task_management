import { useState, useEffect } from "react";
import { useQuery } from "@tanstack/react-query";
import { useAuth } from "@/hooks/useAuth";
import { useToast } from "@/hooks/use-toast";
import { isUnauthorizedError } from "@/lib/authUtils";
import Sidebar from "@/components/Sidebar";
import Calendar from "@/components/Calendar";
import TaskTable from "@/components/TaskTable";
import { format } from "date-fns";

export default function Dashboard() {
  const { user, isLoading: authLoading, isAuthenticated } = useAuth();
  const { toast } = useToast();
  const [selectedEmployee, setSelectedEmployee] = useState<any>(null);
  const [selectedDate, setSelectedDate] = useState<Date>(new Date());

  // Redirect to login if not authenticated
  useEffect(() => {
    if (!authLoading && !isAuthenticated) {
      toast({
        title: "Unauthorized",
        description: "You are logged out. Logging in again...",
        variant: "destructive",
      });
      setTimeout(() => {
        window.location.href = "/api/login";
      }, 500);
      return;
    }
  }, [isAuthenticated, authLoading, toast]);

  const { data: departments = [], isLoading: departmentsLoading } = useQuery({
    queryKey: ["/api/departments"],
    enabled: isAuthenticated,
  });

  const { data: employees = [], isLoading: employeesLoading } = useQuery({
    queryKey: ["/api/employees"],
    enabled: isAuthenticated,
  });

  // Set current user as selected employee by default for employees
  useEffect(() => {
    if (user && employees.length > 0 && !selectedEmployee) {
      if (user.role === 'employee') {
        const currentUserEmployee = employees.find(emp => emp.id === user.id);
        if (currentUserEmployee) {
          setSelectedEmployee(currentUserEmployee);
        }
      }
    }
  }, [user, employees, selectedEmployee]);

  const handleEmployeeSelect = (employee: any) => {
    // Employees can only select themselves
    if (user?.role === 'employee' && employee.id !== user.id) {
      toast({
        title: "Access Denied",
        description: "You can only view your own tasks.",
        variant: "destructive",
      });
      return;
    }
    setSelectedEmployee(employee);
  };

  const handleDateSelect = (date: Date) => {
    setSelectedDate(date);
  };

  if (authLoading) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <div className="animate-spin rounded-full h-8 w-8 border-2 border-primary border-t-transparent"></div>
      </div>
    );
  }

  if (!isAuthenticated) {
    return null; // Will redirect
  }

  return (
    <div className="flex h-screen bg-gray-50" data-testid="dashboard">
      <Sidebar
        departments={departments}
        employees={employees}
        selectedEmployee={selectedEmployee}
        onEmployeeSelect={handleEmployeeSelect}
        currentUser={user}
        isLoading={departmentsLoading || employeesLoading}
        data-testid="sidebar"
      />

      <div className="flex-1 flex flex-col overflow-hidden">
        {/* Header */}
        <header className="bg-white border-b border-gray-200 px-6 py-4 shadow-sm">
          <div className="flex items-center justify-between">
            <div>
              <h1 className="text-2xl font-bold text-gray-900" data-testid="text-title">Task Management</h1>
              <p className="text-sm text-gray-600 mt-1">
                {selectedEmployee ? (
                  <>
                    <span data-testid="text-selected-employee">
                      {selectedEmployee.firstName} {selectedEmployee.lastName}
                    </span> - 
                    <span className="text-primary font-medium ml-1" data-testid="text-department">
                      {selectedEmployee.department?.name || 'No Department'}
                    </span>
                  </>
                ) : (
                  <span data-testid="text-no-selection">Select an employee to view tasks</span>
                )}
              </p>
            </div>
            <div className="flex items-center space-x-4">
              <div className="text-right">
                <div className="text-sm font-medium text-gray-900" data-testid="text-current-date">
                  {format(selectedDate, 'MMMM d, yyyy')}
                </div>
                <div className="text-xs text-gray-500">Selected Date</div>
              </div>
              <div className="w-6 h-6 text-primary">
                <svg className="w-full h-full" fill="currentColor" viewBox="0 0 20 20">
                  <path fillRule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clipRule="evenodd" />
                </svg>
              </div>
            </div>
          </div>
        </header>

        {/* Content Area */}
        <main className="flex-1 overflow-auto bg-gray-50">
          <div className="max-w-7xl mx-auto px-6 py-6">
            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
              <div className="lg:col-span-1">
                <Calendar
                  selectedDate={selectedDate}
                  onDateSelect={handleDateSelect}
                  data-testid="calendar"
                />
              </div>

              <div className="lg:col-span-2">
                <TaskTable
                  selectedEmployee={selectedEmployee}
                  selectedDate={selectedDate}
                  currentUser={user}
                  data-testid="task-table"
                />
              </div>
            </div>
          </div>
        </main>
      </div>
    </div>
  );
}
