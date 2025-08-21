import { Card, CardContent } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Calendar, Users, Clock } from "lucide-react";

export default function Landing() {
  return (
    <div className="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 flex items-center justify-center p-4">
      <div className="max-w-md w-full space-y-8">
        <Card className="shadow-lg">
          <CardContent className="p-8">
            <div className="text-center">
              <div className="w-16 h-16 bg-primary rounded-full flex items-center justify-center mx-auto mb-4">
                <Calendar className="w-8 h-8 text-white" />
              </div>
              <h1 className="text-3xl font-bold text-gray-900 mb-2">TaskFlow</h1>
              <p className="text-gray-600 mb-8">Employee Task Management System</p>
            </div>

            <div className="space-y-4 mb-8">
              <div className="flex items-center space-x-3 text-gray-600">
                <Users className="w-5 h-5 text-primary" />
                <span className="text-sm">Department-based organization</span>
              </div>
              <div className="flex items-center space-x-3 text-gray-600">
                <Clock className="w-5 h-5 text-primary" />
                <span className="text-sm">2-hour time block scheduling</span>
              </div>
              <div className="flex items-center space-x-3 text-gray-600">
                <Calendar className="w-5 h-5 text-primary" />
                <span className="text-sm">Calendar-based task management</span>
              </div>
            </div>

            <Button 
              className="w-full" 
              size="lg"
              onClick={() => window.location.href = '/api/login'}
              data-testid="button-login"
            >
              Sign In to Continue
            </Button>

            <div className="mt-6 p-4 bg-gray-50 rounded-lg">
              <p className="text-sm text-gray-600 mb-2 font-medium">Role-based Access:</p>
              <div className="space-y-1 text-xs text-gray-500">
                <div><span className="font-medium">Superadmin:</span> Full system control</div>
                <div><span className="font-medium">Admin:</span> View-only access</div>
                <div><span className="font-medium">Employee:</span> Manage own tasks</div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  );
}
