# Overview

TaskFlow is a role-based task management web application built with a modern full-stack architecture. The system enables employees to log and update their tasks in 2-hour time blocks, with department-based organization and role-specific access controls. The application features three user roles: superadmin (full system control), admin (view-only access), and employee (manage own tasks), with an intuitive sidebar navigation through departments → employees → calendar → tasks.

# User Preferences

Preferred communication style: Simple, everyday language.

# System Architecture

## Frontend Architecture
- **Framework**: React 18 with TypeScript and Vite for fast development and building
- **UI Library**: Shadcn/ui components with Radix UI primitives for accessibility
- **Styling**: Tailwind CSS with CSS variables for theming and dark mode support
- **State Management**: TanStack Query (React Query) for server state management and caching
- **Routing**: Wouter for lightweight client-side routing
- **Forms**: React Hook Form with Zod validation for type-safe form handling

## Backend Architecture
- **Runtime**: Node.js with Express.js framework
- **Language**: TypeScript with ES modules
- **Authentication**: Replit OIDC integration with Passport.js for secure authentication
- **Session Management**: Express sessions with PostgreSQL storage using connect-pg-simple
- **API Design**: RESTful API with role-based access control middleware

## Database Layer
- **ORM**: Drizzle ORM for type-safe database operations
- **Database**: PostgreSQL with Neon serverless connection pooling
- **Schema**: Shared TypeScript schema definitions between client and server
- **Migrations**: Drizzle Kit for database schema management

## Core Data Models
- **Users**: ID, email, name, role (superadmin/admin/employee), department assignment
- **Departments**: Organizational units for grouping employees
- **Tasks**: Time-blocked entries (2-hour intervals) with date and description
- **Sessions**: Secure session storage for authentication state

## Authentication & Authorization
- **Identity Provider**: Replit OIDC for single sign-on authentication
- **Role System**: Three-tier role hierarchy with granular permissions
- **Session Security**: Secure cookies with HTTPS and proper session management
- **Access Control**: Route-level and data-level authorization based on user roles

## Development Tooling
- **Build System**: Vite for fast development server and optimized production builds
- **Type Safety**: Full TypeScript coverage across frontend, backend, and shared code
- **Code Quality**: ESLint and Prettier integration via Replit environment
- **Path Aliases**: Configured import aliases for cleaner code organization

# External Dependencies

## Database Services
- **Neon Database**: Serverless PostgreSQL hosting with connection pooling
- **Database URL**: Environment-based configuration for secure connection management

## Authentication Services
- **Replit OIDC**: Identity provider for user authentication and profile management
- **Session Storage**: PostgreSQL-backed session persistence

## UI Component Libraries
- **Radix UI**: Accessible, unstyled UI primitives for complex components
- **Lucide React**: Consistent icon library with tree-shaking support
- **Tailwind CSS**: Utility-first CSS framework with design system integration

## Development Dependencies
- **Replit Platform**: Development environment with integrated database provisioning
- **Cartographer**: Replit-specific development tooling for enhanced debugging
- **Runtime Error Overlay**: Development-time error reporting and debugging