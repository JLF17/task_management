import type { Express } from "express";
import { createServer, type Server } from "http";
import { storage } from "./storage";
import { setupAuth, isAuthenticated } from "./replitAuth";
import { insertDepartmentSchema, insertTaskSchema } from "@shared/schema";
import { z } from "zod";
import { handlePHP } from "./php-handler";

export async function registerRoutes(app: Express): Promise<Server> {
  // PHP routes - handle before other middleware
  app.get('/login', handlePHP);
  app.post('/login', handlePHP);
  app.get('/logout', handlePHP);
  app.get('/tasks', handlePHP);
  app.post('/tasks', handlePHP);
  app.get('/addDepartment', handlePHP);
  app.post('/addDepartment', handlePHP);
  app.get('/addEmployee', handlePHP);
  app.post('/addEmployee', handlePHP);
  app.get('/', handlePHP);
  
  // Auth middleware
  await setupAuth(app);

  // Auth routes
  app.get('/api/auth/user', isAuthenticated, async (req: any, res) => {
    try {
      const userId = req.user.claims.sub;
      const user = await storage.getUser(userId);
      res.json(user);
    } catch (error) {
      console.error("Error fetching user:", error);
      res.status(500).json({ message: "Failed to fetch user" });
    }
  });

  // Department routes
  app.get('/api/departments', isAuthenticated, async (req: any, res) => {
    try {
      const departments = await storage.getDepartments();
      res.json(departments);
    } catch (error) {
      console.error("Error fetching departments:", error);
      res.status(500).json({ message: "Failed to fetch departments" });
    }
  });

  app.post('/api/departments', isAuthenticated, async (req: any, res) => {
    try {
      const user = await storage.getUser(req.user.claims.sub);
      if (user?.role !== 'superadmin') {
        return res.status(403).json({ message: "Only superadmin can create departments" });
      }

      const validatedData = insertDepartmentSchema.parse(req.body);
      const department = await storage.createDepartment(validatedData);
      res.json(department);
    } catch (error) {
      if (error instanceof z.ZodError) {
        return res.status(400).json({ message: "Invalid input", errors: error.errors });
      }
      console.error("Error creating department:", error);
      res.status(500).json({ message: "Failed to create department" });
    }
  });

  // Employee routes
  app.get('/api/departments/:id/employees', isAuthenticated, async (req: any, res) => {
    try {
      const departmentId = parseInt(req.params.id);
      const employees = await storage.getEmployeesByDepartment(departmentId);
      res.json(employees);
    } catch (error) {
      console.error("Error fetching employees:", error);
      res.status(500).json({ message: "Failed to fetch employees" });
    }
  });

  app.get('/api/employees', isAuthenticated, async (req: any, res) => {
    try {
      const employees = await storage.getAllEmployees();
      res.json(employees);
    } catch (error) {
      console.error("Error fetching employees:", error);
      res.status(500).json({ message: "Failed to fetch employees" });
    }
  });

  // Task routes
  app.get('/api/tasks', isAuthenticated, async (req: any, res) => {
    try {
      const { userId, date } = req.query;
      const currentUser = await storage.getUser(req.user.claims.sub);
      
      // Permission check
      if (currentUser?.role === 'employee' && userId !== req.user.claims.sub) {
        return res.status(403).json({ message: "Employees can only view their own tasks" });
      }

      if (!userId || !date) {
        return res.status(400).json({ message: "userId and date are required" });
      }

      const tasks = await storage.getTasksByUserAndDate(userId as string, date as string);
      res.json(tasks);
    } catch (error) {
      console.error("Error fetching tasks:", error);
      res.status(500).json({ message: "Failed to fetch tasks" });
    }
  });

  app.post('/api/tasks', isAuthenticated, async (req: any, res) => {
    try {
      const currentUser = await storage.getUser(req.user.claims.sub);
      const validatedData = insertTaskSchema.parse(req.body);
      
      // Permission check
      if (currentUser?.role === 'employee' && validatedData.userId !== req.user.claims.sub) {
        return res.status(403).json({ message: "Employees can only update their own tasks" });
      }

      if (currentUser?.role === 'admin') {
        return res.status(403).json({ message: "Admins have view-only access" });
      }

      const task = await storage.upsertTask(validatedData);
      res.json(task);
    } catch (error) {
      if (error instanceof z.ZodError) {
        return res.status(400).json({ message: "Invalid input", errors: error.errors });
      }
      console.error("Error saving task:", error);
      res.status(500).json({ message: "Failed to save task" });
    }
  });

  app.delete('/api/tasks/:id', isAuthenticated, async (req: any, res) => {
    try {
      const currentUser = await storage.getUser(req.user.claims.sub);
      
      if (currentUser?.role !== 'superadmin') {
        return res.status(403).json({ message: "Only superadmin can delete tasks" });
      }

      const taskId = parseInt(req.params.id);
      await storage.deleteTask(taskId);
      res.json({ message: "Task deleted successfully" });
    } catch (error) {
      console.error("Error deleting task:", error);
      res.status(500).json({ message: "Failed to delete task" });
    }
  });

  const httpServer = createServer(app);
  return httpServer;
}
