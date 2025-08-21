import { useState, useEffect } from "react";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { Card, CardContent, CardHeader } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Textarea } from "@/components/ui/textarea";
import { Skeleton } from "@/components/ui/skeleton";
import { useToast } from "@/hooks/use-toast";
import { apiRequest } from "@/lib/queryClient";
import { isUnauthorizedError } from "@/lib/authUtils";
import { format } from "date-fns";
import { Save, Download, Trash2, CheckCircle, Clock, AlertTriangle, Circle, Pause } from "lucide-react";

interface TaskTableProps {
  selectedEmployee: any;
  selectedDate: Date;
  currentUser: any;
}

const TIME_BLOCKS = [
  { id: '08:00-10:00', label: '08:00-10:00', period: 'Morning' },
  { id: '10:00-12:00', label: '10:00-12:00', period: 'Mid-morning' },
  { id: '12:00-14:00', label: '12:00-14:00', period: 'Lunch Break' },
  { id: '14:00-16:00', label: '14:00-16:00', period: 'Afternoon' },
  { id: '16:00-18:00', label: '16:00-18:00', period: 'Late afternoon' },
];

const getStatusInfo = (description: string, timeBlock: string) => {
  if (!description || description.trim() === '') {
    return { status: 'Not Started', icon: Circle, color: 'bg-gray-100 text-gray-800' };
  }
  
  if (timeBlock === '12:00-14:00') {
    return { status: 'Break', icon: Pause, color: 'bg-gray-100 text-gray-800' };
  }
  
  // Simple heuristics for demo purposes
  if (description.toLowerCase().includes('complete') || description.toLowerCase().includes('done')) {
    return { status: 'Complete', icon: CheckCircle, color: 'bg-green-100 text-green-800' };
  }
  
  if (description.toLowerCase().includes('progress') || description.toLowerCase().includes('working')) {
    return { status: 'In Progress', icon: Clock, color: 'bg-blue-100 text-blue-800' };
  }
  
  return { status: 'Pending', icon: AlertTriangle, color: 'bg-yellow-100 text-yellow-800' };
};

export default function TaskTable({ selectedEmployee, selectedDate, currentUser }: TaskTableProps) {
  const { toast } = useToast();
  const queryClient = useQueryClient();
  const [taskData, setTaskData] = useState<Record<string, string>>({});
  const [hasChanges, setHasChanges] = useState(false);
  const [isSaving, setIsSaving] = useState(false);

  const dateString = format(selectedDate, 'yyyy-MM-dd');

  const { data: tasks = [], isLoading } = useQuery({
    queryKey: ['/api/tasks', { userId: selectedEmployee?.id, date: dateString }],
    enabled: !!selectedEmployee,
    retry: (failureCount, error) => {
      if (isUnauthorizedError(error as Error)) {
        toast({
          title: "Unauthorized",
          description: "You are logged out. Logging in again...",
          variant: "destructive",
        });
        setTimeout(() => {
          window.location.href = "/api/login";
        }, 500);
        return false;
      }
      return failureCount < 3;
    },
  });

  // Initialize task data when tasks are loaded
  useEffect(() => {
    const newTaskData: Record<string, string> = {};
    TIME_BLOCKS.forEach(block => {
      const existingTask = tasks.find(task => task.timeBlock === block.id);
      newTaskData[block.id] = existingTask?.description || '';
    });
    setTaskData(newTaskData);
    setHasChanges(false);
  }, [tasks]);

  const saveTaskMutation = useMutation({
    mutationFn: async (taskInput: any) => {
      const response = await apiRequest('POST', '/api/tasks', taskInput);
      return response.json();
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['/api/tasks'] });
      setHasChanges(false);
      setIsSaving(false);
      toast({
        title: "Success",
        description: "Tasks saved successfully!",
      });
    },
    onError: (error) => {
      setIsSaving(false);
      if (isUnauthorizedError(error as Error)) {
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
      toast({
        title: "Error",
        description: "Failed to save tasks. Please try again.",
        variant: "destructive",
      });
    },
  });

  const handleTaskChange = (timeBlock: string, value: string) => {
    setTaskData(prev => ({
      ...prev,
      [timeBlock]: value
    }));
    setHasChanges(true);
  };

  const handleSaveTasks = async () => {
    if (!selectedEmployee || isSaving) return;
    
    setIsSaving(true);
    
    try {
      // Save all tasks with changes
      const savePromises = TIME_BLOCKS.map(block => {
        if (taskData[block.id] !== undefined) {
          return saveTaskMutation.mutateAsync({
            userId: selectedEmployee.id,
            taskDate: dateString,
            timeBlock: block.id,
            description: taskData[block.id] || '',
          });
        }
        return Promise.resolve();
      });
      
      await Promise.all(savePromises);
    } catch (error) {
      // Error handling is done in the mutation
    }
  };

  const handleClearAll = () => {
    if (currentUser?.role === 'admin') {
      toast({
        title: "Access Denied",
        description: "Admins have view-only access.",
        variant: "destructive",
      });
      return;
    }

    const newTaskData: Record<string, string> = {};
    TIME_BLOCKS.forEach(block => {
      newTaskData[block.id] = '';
    });
    setTaskData(newTaskData);
    setHasChanges(true);
  };

  const canEdit = () => {
    if (!currentUser || !selectedEmployee) return false;
    
    if (currentUser.role === 'admin') return false;
    if (currentUser.role === 'employee' && selectedEmployee.id !== currentUser.id) return false;
    
    return true;
  };

  const getTaskStats = () => {
    let completed = 0;
    let inProgress = 0;
    let pending = 0;
    let notStarted = 0;

    TIME_BLOCKS.forEach(block => {
      const description = taskData[block.id] || '';
      const { status } = getStatusInfo(description, block.id);
      
      switch (status) {
        case 'Complete':
          completed++;
          break;
        case 'In Progress':
          inProgress++;
          break;
        case 'Pending':
          pending++;
          break;
        default:
          notStarted++;
          break;
      }
    });

    return { completed, inProgress, pending, notStarted };
  };

  if (!selectedEmployee) {
    return (
      <Card className="shadow-sm" data-testid="task-table-empty">
        <CardContent className="p-8 text-center">
          <div className="text-gray-400 mb-4">
            <Circle className="w-12 h-12 mx-auto" />
          </div>
          <h3 className="text-lg font-medium text-gray-900 mb-2">No Employee Selected</h3>
          <p className="text-gray-500">Please select an employee from the sidebar to view their tasks.</p>
        </CardContent>
      </Card>
    );
  }

  const stats = getTaskStats();

  return (
    <div className="space-y-6" data-testid="task-table">
      <Card className="shadow-sm">
        {/* Task Header */}
        <CardHeader className="border-b border-gray-200">
          <div className="flex items-center justify-between">
            <div>
              <h2 className="text-lg font-semibold text-gray-900">Daily Tasks</h2>
              <p className="text-sm text-gray-600 mt-1">
                <span data-testid="text-task-date">{format(selectedDate, 'MMMM d, yyyy')}</span> - 
                <span className="ml-1" data-testid="text-task-employee">
                  {selectedEmployee.firstName} {selectedEmployee.lastName}
                </span>
              </p>
            </div>
            <div className="flex items-center space-x-3">
              {isSaving && (
                <div className="flex items-center space-x-2">
                  <div className="animate-spin rounded-full h-4 w-4 border-2 border-primary border-t-transparent"></div>
                  <span className="text-sm text-gray-500">Saving...</span>
                </div>
              )}
              {canEdit() && (
                <Button
                  onClick={handleSaveTasks}
                  disabled={!hasChanges || isSaving}
                  className="flex items-center space-x-2"
                  data-testid="button-save-tasks"
                >
                  <Save className="w-4 h-4" />
                  <span>Save Tasks</span>
                </Button>
              )}
            </div>
          </div>
        </CardHeader>

        {/* Task Table */}
        <div className="overflow-x-auto">
          <table className="w-full">
            <thead className="bg-gray-50">
              <tr>
                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-32">
                  Time Block
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Task Description
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">
                  Status
                </th>
              </tr>
            </thead>
            <tbody className="bg-white divide-y divide-gray-200">
              {isLoading ? (
                TIME_BLOCKS.map(block => (
                  <tr key={block.id}>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <Skeleton className="h-4 w-20" />
                    </td>
                    <td className="px-6 py-4">
                      <Skeleton className="h-16 w-full" />
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <Skeleton className="h-6 w-16" />
                    </td>
                  </tr>
                ))
              ) : (
                TIME_BLOCKS.map(block => {
                  const description = taskData[block.id] || '';
                  const { status, icon: StatusIcon, color } = getStatusInfo(description, block.id);
                  
                  return (
                    <tr key={block.id} className="hover:bg-gray-50 transition-colors" data-testid={`row-task-${block.id}`}>
                      <td className="px-6 py-4 whitespace-nowrap">
                        <div className="text-sm font-medium text-gray-900">{block.label}</div>
                        <div className="text-xs text-gray-500">{block.period}</div>
                      </td>
                      <td className="px-6 py-4">
                        <Textarea
                          value={description}
                          onChange={(e) => handleTaskChange(block.id, e.target.value)}
                          disabled={!canEdit()}
                          className="w-full resize-none transition-colors"
                          rows={2}
                          placeholder={canEdit() ? "Enter task description..." : "No task assigned"}
                          data-testid={`textarea-task-${block.id}`}
                        />
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap">
                        <span className={`inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${color}`} data-testid={`status-${block.id}`}>
                          <StatusIcon className="w-3 h-3 mr-1" />
                          {status}
                        </span>
                      </td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        </div>

        {/* Footer Actions */}
        <div className="px-6 py-4 bg-gray-50 border-t border-gray-200 rounded-b-xl">
          <div className="flex items-center justify-between">
            <div className="flex items-center space-x-4">
              <div className="text-sm text-gray-600">
                <span className="font-medium">{TIME_BLOCKS.length}</span> time blocks configured
              </div>
              <div className="text-sm text-gray-600">
                Last updated: <span className="font-medium">{format(new Date(), 'h:mm a')}</span>
              </div>
            </div>
            <div className="flex items-center space-x-2">
              {canEdit() && (
                <Button
                  variant="outline"
                  size="sm"
                  onClick={handleClearAll}
                  className="flex items-center space-x-2"
                  data-testid="button-clear-all"
                >
                  <Trash2 className="w-4 h-4" />
                  <span>Clear All</span>
                </Button>
              )}
              <Button
                variant="outline"
                size="sm"
                className="flex items-center space-x-2"
                data-testid="button-export"
              >
                <Download className="w-4 h-4" />
                <span>Export</span>
              </Button>
            </div>
          </div>
        </div>
      </Card>

      {/* Task Statistics */}
      <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
        <Card className="p-4 shadow-sm">
          <div className="flex items-center space-x-3">
            <div className="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
              <CheckCircle className="w-5 h-5 text-green-600" />
            </div>
            <div>
              <p className="text-2xl font-bold text-gray-900" data-testid="stat-completed">{stats.completed}</p>
              <p className="text-sm text-gray-500">Completed</p>
            </div>
          </div>
        </Card>
        
        <Card className="p-4 shadow-sm">
          <div className="flex items-center space-x-3">
            <div className="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
              <Clock className="w-5 h-5 text-blue-600" />
            </div>
            <div>
              <p className="text-2xl font-bold text-gray-900" data-testid="stat-progress">{stats.inProgress}</p>
              <p className="text-sm text-gray-500">In Progress</p>
            </div>
          </div>
        </Card>
        
        <Card className="p-4 shadow-sm">
          <div className="flex items-center space-x-3">
            <div className="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
              <AlertTriangle className="w-5 h-5 text-yellow-600" />
            </div>
            <div>
              <p className="text-2xl font-bold text-gray-900" data-testid="stat-pending">{stats.pending}</p>
              <p className="text-sm text-gray-500">Pending</p>
            </div>
          </div>
        </Card>
        
        <Card className="p-4 shadow-sm">
          <div className="flex items-center space-x-3">
            <div className="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center">
              <Circle className="w-5 h-5 text-gray-600" />
            </div>
            <div>
              <p className="text-2xl font-bold text-gray-900" data-testid="stat-not-started">{stats.notStarted}</p>
              <p className="text-sm text-gray-500">Not Started</p>
            </div>
          </div>
        </Card>
      </div>
    </div>
  );
}
