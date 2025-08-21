import {
  users,
  departments,
  tasks,
  type User,
  type UpsertUser,
  type Department,
  type InsertDepartment,
  type Task,
  type InsertTask,
  type UserWithDepartment,
} from "@shared/schema";
import { db } from "./db";
import { eq, and } from "drizzle-orm";

export interface IStorage {
  // User operations (mandatory for Replit Auth)
  getUser(id: string): Promise<User | undefined>;
  upsertUser(user: UpsertUser): Promise<User>;
  
  // Department operations
  getDepartments(): Promise<Department[]>;
  createDepartment(department: InsertDepartment): Promise<Department>;
  
  // Employee operations
  getEmployeesByDepartment(departmentId: number): Promise<UserWithDepartment[]>;
  getAllEmployees(): Promise<UserWithDepartment[]>;
  
  // Task operations
  getTasksByUserAndDate(userId: string, date: string): Promise<Task[]>;
  upsertTask(task: InsertTask): Promise<Task>;
  deleteTask(id: number): Promise<void>;
}

export class DatabaseStorage implements IStorage {
  // User operations
  async getUser(id: string): Promise<User | undefined> {
    const [user] = await db.select().from(users).where(eq(users.id, id));
    return user;
  }

  async upsertUser(userData: UpsertUser): Promise<User> {
    const [user] = await db
      .insert(users)
      .values(userData)
      .onConflictDoUpdate({
        target: users.id,
        set: {
          ...userData,
          updatedAt: new Date(),
        },
      })
      .returning();
    return user;
  }

  // Department operations
  async getDepartments(): Promise<Department[]> {
    return await db.select().from(departments);
  }

  async createDepartment(department: InsertDepartment): Promise<Department> {
    const [newDepartment] = await db
      .insert(departments)
      .values(department)
      .returning();
    return newDepartment;
  }

  // Employee operations
  async getEmployeesByDepartment(departmentId: number): Promise<UserWithDepartment[]> {
    return await db
      .select({
        id: users.id,
        email: users.email,
        firstName: users.firstName,
        lastName: users.lastName,
        profileImageUrl: users.profileImageUrl,
        role: users.role,
        departmentId: users.departmentId,
        createdAt: users.createdAt,
        updatedAt: users.updatedAt,
        department: {
          id: departments.id,
          name: departments.name,
          createdAt: departments.createdAt,
        },
      })
      .from(users)
      .leftJoin(departments, eq(users.departmentId, departments.id))
      .where(eq(users.departmentId, departmentId));
  }

  async getAllEmployees(): Promise<UserWithDepartment[]> {
    return await db
      .select({
        id: users.id,
        email: users.email,
        firstName: users.firstName,
        lastName: users.lastName,
        profileImageUrl: users.profileImageUrl,
        role: users.role,
        departmentId: users.departmentId,
        createdAt: users.createdAt,
        updatedAt: users.updatedAt,
        department: {
          id: departments.id,
          name: departments.name,
          createdAt: departments.createdAt,
        },
      })
      .from(users)
      .leftJoin(departments, eq(users.departmentId, departments.id));
  }

  // Task operations
  async getTasksByUserAndDate(userId: string, date: string): Promise<Task[]> {
    return await db
      .select()
      .from(tasks)
      .where(and(eq(tasks.userId, userId), eq(tasks.taskDate, date)));
  }

  async upsertTask(task: InsertTask): Promise<Task> {
    // Try to find existing task
    const existing = await db
      .select()
      .from(tasks)
      .where(
        and(
          eq(tasks.userId, task.userId),
          eq(tasks.taskDate, task.taskDate),
          eq(tasks.timeBlock, task.timeBlock)
        )
      );

    if (existing.length > 0) {
      // Update existing task
      const [updated] = await db
        .update(tasks)
        .set({
          description: task.description,
          updatedAt: new Date(),
        })
        .where(eq(tasks.id, existing[0].id))
        .returning();
      return updated;
    } else {
      // Insert new task
      const [inserted] = await db
        .insert(tasks)
        .values(task)
        .returning();
      return inserted;
    }
  }

  async deleteTask(id: number): Promise<void> {
    await db.delete(tasks).where(eq(tasks.id, id));
  }
}

export const storage = new DatabaseStorage();
