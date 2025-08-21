import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { Users, User, Building2, LogOut } from "lucide-react";

interface SidebarProps {
  departments: any[];
  employees: any[];
  selectedEmployee: any;
  onEmployeeSelect: (employee: any) => void;
  currentUser: any;
  isLoading: boolean;
}

export default function Sidebar({
  departments,
  employees,
  selectedEmployee,
  onEmployeeSelect,
  currentUser,
  isLoading
}: SidebarProps) {
  const getRoleAbbreviation = (role: string) => {
    switch (role) {
      case 'superadmin': return 'SA';
      case 'admin': return 'A';
      case 'employee': return 'E';
      default: return 'U';
    }
  };

  const getRoleBadgeColor = (role: string) => {
    switch (role) {
      case 'superadmin': return 'bg-red-100 text-red-800';
      case 'admin': return 'bg-blue-100 text-blue-800';
      case 'employee': return 'bg-green-100 text-green-800';
      default: return 'bg-gray-100 text-gray-800';
    }
  };

  const getEmployeesByDepartment = (departmentId: number) => {
    return employees.filter(emp => emp.departmentId === departmentId);
  };

  return (
    <div className="w-64 bg-sidebar border-r border-sidebar-border flex flex-col shadow-sm" data-testid="sidebar">
      {/* User Info Header */}
      <div className="p-4 border-b border-sidebar-border bg-white">
        <div className="flex items-center space-x-3">
          <div className="w-10 h-10 bg-primary rounded-full flex items-center justify-center">
            <User className="w-5 h-5 text-white" />
          </div>
          <div className="flex-1 min-w-0">
            <p className="text-sm font-semibold text-gray-900" data-testid="text-current-user">
              {currentUser?.firstName} {currentUser?.lastName}
            </p>
            <div className="text-xs">
              <span className={`inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${getRoleBadgeColor(currentUser?.role)}`} data-testid="badge-user-role">
                {currentUser?.role}
              </span>
            </div>
          </div>
        </div>
      </div>

      {/* Departments & Employees */}
      <div className="flex-1 overflow-y-auto p-4">
        <div className="space-y-3">
          <h3 className="text-sm font-semibold text-gray-700 uppercase tracking-wider flex items-center space-x-2">
            <Building2 className="w-4 h-4" />
            <span>Departments</span>
          </h3>
          
          {isLoading ? (
            <div className="space-y-2">
              <Skeleton className="h-20 w-full" />
              <Skeleton className="h-20 w-full" />
            </div>
          ) : (
            <div className="space-y-2">
              {departments.map(department => {
                const departmentEmployees = getEmployeesByDepartment(department.id);
                
                return (
                  <Card key={department.id} className="shadow-sm" data-testid={`card-department-${department.id}`}>
                    <div className="p-3 border-b border-gray-100">
                      <div className="flex items-center space-x-2">
                        <Users className="w-4 h-4 text-primary" />
                        <h4 className="font-medium text-gray-900" data-testid={`text-department-${department.id}`}>
                          {department.name}
                        </h4>
                        <span className="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded-full">
                          {departmentEmployees.length} employees
                        </span>
                      </div>
                    </div>
                    <div className="p-2 space-y-1">
                      {departmentEmployees.map(employee => (
                        <Button
                          key={employee.id}
                          variant="ghost"
                          size="sm"
                          onClick={() => onEmployeeSelect(employee)}
                          className={`w-full justify-start text-left h-auto py-2 ${
                            selectedEmployee?.id === employee.id 
                              ? 'bg-blue-50 text-primary border border-blue-200' 
                              : 'hover:bg-blue-50 hover:text-primary'
                          }`}
                          data-testid={`button-employee-${employee.id}`}
                        >
                          <div className="flex items-center space-x-2 w-full">
                            <div className={`w-6 h-6 rounded-full flex items-center justify-center ${
                              selectedEmployee?.id === employee.id 
                                ? 'bg-primary' 
                                : 'bg-gray-200'
                            }`}>
                              <User className={`w-3 h-3 ${
                                selectedEmployee?.id === employee.id 
                                  ? 'text-white' 
                                  : 'text-gray-500'
                              }`} />
                            </div>
                            <span className="flex-1 truncate text-sm" data-testid={`text-employee-name-${employee.id}`}>
                              {employee.firstName} {employee.lastName}
                            </span>
                            <span className={`text-xs ${
                              selectedEmployee?.id === employee.id 
                                ? 'text-blue-400' 
                                : 'text-gray-400'
                            }`}>
                              {getRoleAbbreviation(employee.role)}
                            </span>
                          </div>
                        </Button>
                      ))}
                    </div>
                  </Card>
                );
              })}

              {departments.length === 0 && (
                <Card>
                  <CardContent className="p-4 text-center text-gray-500">
                    <Building2 className="w-8 h-8 mx-auto mb-2 text-gray-400" />
                    <p className="text-sm">No departments found</p>
                  </CardContent>
                </Card>
              )}
            </div>
          )}
        </div>
      </div>

      {/* Logout Button */}
      <div className="p-4 border-t border-sidebar-border">
        <Button
          variant="outline"
          size="sm"
          onClick={() => window.location.href = '/api/logout'}
          className="w-full justify-center"
          data-testid="button-logout"
        >
          <LogOut className="w-4 h-4 mr-2" />
          Logout
        </Button>
      </div>
    </div>
  );
}
