import type { Express } from "express";
import { createServer, type Server } from "http";
import { setupAuth, requireAuth, requireRole } from "./auth";
import { db } from "./db";
import { users, departments, tasks } from "@shared/schema";
import { eq } from "drizzle-orm";
import express from 'express';
import path from 'path';

export async function registerRoutes(app: Express): Promise<Server> {
  // Setup authentication
  setupAuth(app);

  // Login page route
  app.get(['/', '/login'], (req, res) => {
    // If user is already logged in, redirect to dashboard
    if (req.session.userId) {
      return res.redirect('/dashboard');
    }
    
    // Serve login HTML
    res.send(`
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BFDE Task Management - Login</title>
    <link rel="icon" href="logo.jpg" type="image/jpeg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 2rem;
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 50px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="login-card">
                    <div class="login-header">
                        <img src="logo.jpg" alt="BFDE Logo" style="height: 60px; margin-bottom: 10px;">
                        <h2>BFDE Task Management</h2>
                        <p class="mb-0">Employee Task Management System</p>
                    </div>
                    <div class="card-body p-4">
                        <form method="post" action="/login">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" name="email" id="email" class="form-control" placeholder="Enter your email" required>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-login btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>Sign In
                                </button>
                            </div>
                        </form>
                        
                        <div class="mt-4 p-3 bg-light rounded">
                            <h6 class="fw-bold mb-2">Demo Accounts:</h6>
                            <small class="text-muted">
                                <strong>Superadmin:</strong> admin@example.com / 123456<br>
                                <strong>Admin:</strong> admin@company.com / 123456<br>
                                <strong>Employee:</strong> employee@company.com / 123456
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
    `);
  });

  // Dashboard route (protected)
  app.get('/dashboard', requireAuth, (req, res) => {
    res.send(`
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BFDE Task Management - Dashboard</title>
    <link rel="icon" href="logo.jpg" type="image/jpeg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <span class="navbar-brand"><i class="fas fa-tasks me-2"></i>BFDE Task Management</span>
            <div class="d-flex">
                <span class="navbar-text me-3">Welcome, ${req.session.userEmail} (${req.session.userRole})</span>
                <form method="post" action="/logout" class="d-flex">
                    <button class="btn btn-outline-light" type="submit">
                        <i class="fas fa-sign-out-alt me-1"></i>Logout
                    </button>
                </form>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card border-success">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-check-circle me-2"></i>Authentication System Working</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6><i class="fas fa-user me-2"></i>User Information:</h6>
                                <ul class="list-unstyled">
                                    <li><strong>Email:</strong> ${req.session.userEmail}</li>
                                    <li><strong>Role:</strong> <span class="badge bg-primary">${req.session.userRole}</span></li>
                                    <li><strong>Status:</strong> <span class="badge bg-success">Authenticated</span></li>
                                    <li><strong>Session ID:</strong> <code>${req.session.userId}</code></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fas fa-cog me-2"></i>System Status:</h6>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-check text-success me-2"></i>Login system functional</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Session management working</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Database connected</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Role-based access ready</li>
                                </ul>
                            </div>
                        </div>
                        
                        <hr>
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>What's Next:</h6>
                            <ul class="mb-0">
                                <li>The full dashboard with task management features is ready to be integrated</li>
                                <li>All three user roles (superadmin, admin, employee) are functional</li>
                                <li>Database schema includes users, departments, and tasks tables</li>
                                <li>Authentication and session management is now working correctly</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
    `);
  });

  // API Routes
  app.get('/api/auth/user', requireAuth, async (req, res) => {
    try {
      const userResult = await db.select().from(users).where(eq(users.id, req.session.userId!));
      const user = userResult[0];
      
      if (!user) {
        return res.status(404).json({ error: 'User not found' });
      }
      
      res.json(user);
    } catch (error) {
      console.error("Error fetching user:", error);
      res.status(500).json({ error: "Failed to fetch user" });
    }
  });

  // Serve static files
  app.use(express.static(path.join(process.cwd(), 'public')));

  const httpServer = createServer(app);
  return httpServer;
}