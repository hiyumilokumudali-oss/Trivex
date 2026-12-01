# TRIVEX – AI-Powered Freelancing Platform

**Three Forces. One Platform. Where Clients, Freelancers and AI Come Together.**

## About the Project

TRIVEX is an AI-powered freelancing platform developed as a group project for the Information Management and Retrieval (IMR) module.

The platform brings clients, freelancers, and AI services together in one environment. It aims to help clients find suitable talent, post projects, and connect with freelancers while providing AI-related services through a centralized platform.

## Main Technologies

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP
- **Database:** Microsoft SQL Server / Azure SQL Database
- **Development Environment:** Visual Studio Code
- **Version Control:** Git and GitHub

## Project Structure

```text
TRIVEX/
├── admin/
├── assets/
│   ├── css/
│   ├── images/
│   └── js/
├── backend/
├── client/
├── config/
├── core/
├── database/
├── docs/
├── freelancer/
├── frontend/
├── includes/
├── manager/
├── public/
└── uploads/
```

## Team Development Guidelines

All six team members work on separate GitHub branches to keep development organized and prevent conflicts.

- Each member must work only on their assigned branch.
- The `main` branch contains approved shared project updates.
- Changes must be submitted through Pull Requests.
- Shared files and configurations should not be modified without team agreement.
- Database credentials must remain private and must never be committed to GitHub.

## Setup Documentation

Refer to the following guides before starting development:

1. [Team Development Setup Guide](docs/TRIVEX_Team_Development_Setup_Guide.md)
2. [Individual Setup Guide – Members 02–06](docs/TRIVEX_Members_02-06_Setup_Guide.md)

## Team Branch Allocation

| Member | Responsibility | Branch |
|---|---|---|
| Member 01 | Public Website & Authentication | `Public-auth` |
| Member 02 | Core Workflow | `Core-workflow` |
| Member 03 | Freelancer Module | `Freelancer-module` |
| Member 04 | Client Module | `Client-module` |
| Member 05 | Admin Module | `Admin-module` |
| Member 06 | Manager Module | `Manager-module` |

## Important

- Never commit `.env` files or database passwords.
- Use `.env.example` as the shared configuration template.
- Do not push directly to `main`.
- Always pull the latest approved changes before starting new work.

---

**TRIVEX – Three Forces. One Platform.**