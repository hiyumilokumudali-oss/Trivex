# TRIVEX – Team Development Setup Guide

This guide helps all six members set up the same project locally and work independently without mixing files or Git branches.

## 1. Before starting

Each member needs:
- Access to the TRIVEX GitHub repository: https://github.com/hiyumilokumudali-oss/Trivex
- Git for Windows
- Visual Studio Code
- PHP 8.4 (64-bit, Non-Thread-Safe) and the SQL Server PHP drivers / Microsoft ODBC Driver 18, as required by the shared PHP database configuration
- Their own assigned Azure SQL username and password

Never share database passwords in GitHub, group chats, screenshots, or `.env.example`.

## 2. Clone the repository

Open PowerShell in the folder where you want the project, then run:

```powershell
git clone https://github.com/hiyumilokumudali-oss/Trivex.git
cd Trivex
code .
```

## 3. Switch to your own branch

Run only the command matching your assigned role. Do not develop directly on `main` or another member's branch.

| Member | Assigned branch | Command |
|---|---|---|
| Member 01 | `Public-auth` | `git switch --track origin/Public-auth` |
| Member 02 | `Core-workflow` | `git switch --track origin/Core-workflow` |
| Member 03 | `Freelancer-module` | `git switch --track origin/Freelancer-module` |
| Member 04 | `Client-module` | `git switch --track origin/Client-module` |
| Member 05 | `Admin-module` | `git switch --track origin/Admin-module` |
| Member 06 | `Manager-module` | `git switch --track origin/Manager-module` |

Check your branch:

```powershell
git branch --show-current
git status
```

The branch name must match your assigned branch. If Git says the branch already exists locally, do not repeat the tracking command; run `git switch YOUR-BRANCH-NAME` instead.

## 4. Create your private database configuration

In the project root, copy the example environment file:

```powershell
Copy-Item .env.example .env
```

Open `.env` in VS Code and enter only your own assigned database username and password. Keep the shared server/database settings from `.env.example`, unless the project administrator tells you otherwise.

Important:
- `.env` is private and must never be committed or pushed.
- `.env.example` contains placeholders only and is safe to share.
- Never paste passwords into source code or screenshots.
- If a password is accidentally shared, tell the project administrator so it can be changed.

## 5. Run the local PHP project

From the project root:

```powershell
php -v
php -m | findstr /i "pdo_sqlsrv sqlsrv"
php -S localhost:8000 -t public
```

Open `http://localhost:8000/` in a browser.

The SQL Server PHP extensions must be enabled for database-connected pages. If the extension check shows no `pdo_sqlsrv` and `sqlsrv`, ask for setup help before changing shared configuration.

The temporary `public/connection-test.php` is for local connection testing during setup only. It must be removed or protected before public deployment. Do not publish database connection error details.

## 6. Daily Git workflow

Before starting work, make sure you are on your own branch and get the latest version of that branch:

```powershell
git branch --show-current
git pull
```

After making and testing changes:

```powershell
git status
git add .
git status
git commit -m "Describe your changes"
git push origin YOUR-BRANCH-NAME
```

Replace `YOUR-BRANCH-NAME` with your own assigned branch. Review the second `git status` carefully before committing. Never add `.env`.

## 7. Update your branch with approved shared changes

When the project administrator says new changes have been merged into `main`, update your own branch:

```powershell
git switch YOUR-BRANCH-NAME
git status
git fetch origin
git merge origin/main
```

Only merge when your working tree is clean. If Git reports conflicts, stop and ask for help; do not delete files or choose conflict resolutions blindly.

Then publish the updated branch:

```powershell
git push origin YOUR-BRANCH-NAME
```

## 8. Submit completed work

1. Push your work to your own branch.
2. Open the TRIVEX repository on GitHub.
3. Create a Pull Request from your branch into `main`.
4. Explain what you changed and how you tested it.
5. Wait for another authorized team member to review and approve.
6. Do not merge your own PR unless the project administrator explicitly asks you to and repository rules allow it.

## 9. Team rules

- Work only in your assigned branch.
- Do not push directly to `main`.
- Do not rename or delete shared folders without team agreement.
- Do not edit another member's module unless coordinated.
- Use the shared `config`, `includes`, and `assets` foundation consistently.
- Keep credentials in your own ignored `.env` file only.
- Communicate before changing shared database schema, common files, or project-wide configuration.
- Commit small, meaningful changes and test before pushing.

## Assigned branches

- Member 01 – Public website, authentication and related public-facing work: `Public-auth`
- Member 02 – Core workflow: `Core-workflow`
- Member 03 – Freelancer module: `Freelancer-module`
- Member 04 – Client module: `Client-module`
- Member 05 – Admin module: `Admin-module`
- Member 06 – Manager module: `Manager-module`

If any branch name shown by GitHub differs from this guide, stop and confirm the correct branch with the project administrator before switching.
