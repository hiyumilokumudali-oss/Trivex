# TRIVEX – Setup Instructions for Members 02–06

This document is for the five team members who are setting up TRIVEX from home. Follow only the section for your assigned member. Each person must work on their own Git branch.

Repository: https://github.com/hiyumilokumudali-oss/Trivex

## Important team rules

1. Do not work directly on `main`.
2. Do not use another member's branch.
3. Do not push directly to `main`.
4. Do not upload, commit, or share your `.env` file or database password.
5. Do not change or delete shared folders or common configuration without discussing it with the team.
6. If a command gives an error, stop and send the exact error message to the project administrator. Do not try random Git commands.

## Part A – One-time setup (everyone)

### A1. Check the required software

Make sure these are installed:
- Git for Windows
- Visual Studio Code
- PHP 8.4 x64 Non-Thread-Safe
- Microsoft ODBC Driver 18 for SQL Server
- The matching PHP SQL Server extensions: `pdo_sqlsrv` and `sqlsrv`

If Git or VS Code is missing, install it before continuing. If PHP/SQL Server drivers are not configured yet, you can still clone the repository and set up the branch first; ask the project administrator for help before trying to connect to Azure SQL.

### A2. Clone the project

1. Open VS Code.
2. Select **Terminal → New Terminal**.
3. In PowerShell, go to the folder where you want to keep the project. For example:

```powershell
cd C:\TRIVEX
```

If `C:\TRIVEX` does not exist, create it first:

```powershell
New-Item -ItemType Directory -Path C:\TRIVEX
cd C:\TRIVEX
```

4. Clone the repository:

```powershell
git clone https://github.com/hiyumilokumudali-oss/Trivex.git
cd Trivex
code .
```

If the `code .` command is not recognized, open VS Code manually and choose **File → Open Folder**, then select the newly cloned `Trivex` folder.

### A3. Get the latest remote branch information

Run:

```powershell
git fetch origin
git branch -r
```

You should see your assigned branch listed as `origin/BRANCH-NAME`, as well as `origin/main`.

## Part B – Choose ONLY your assigned member section

### Member 02 – Core Workflow

Assigned branch: `Core-workflow`

Run:

```powershell
git switch --track origin/Core-workflow
git merge origin/main
git push origin Core-workflow
```

### Member 03 – Freelancer Module

Assigned branch: `Freelancer-module`

Run:

```powershell
git switch --track origin/Freelancer-module
git merge origin/main
git push origin Freelancer-module
```

### Member 04 – Client Module

Assigned branch: `Client-module`

Run:

```powershell
git switch --track origin/Client-module
git merge origin/main
git push origin Client-module
```

### Member 05 – Admin Module

Assigned branch: `Admin-module`

Run:

```powershell
git switch --track origin/Admin-module
git merge origin/main
git push origin Admin-module
```

### Member 06 – Manager Module

Assigned branch: `Manager-module`

Run:

```powershell
git switch --track origin/Manager-module
git merge origin/main
git push origin Manager-module
```

After running your section, confirm:

```powershell
git branch --show-current
git status
```

The branch shown must be your assigned branch. Ideally, Git reports that the working tree is clean and the branch is up to date with its remote tracking branch.

**If `git switch --track origin/...` says the local branch already exists:** do not create it again. Run `git switch YOUR-BRANCH-NAME`, then `git fetch origin`, `git merge origin/main`, and `git push origin YOUR-BRANCH-NAME`.

**If the merge reports conflicts or says unrelated histories:** stop and contact the project administrator. Do not use `--allow-unrelated-histories`, `reset --hard`, or delete files.

## Part C – Create your own local database settings

Do this after your branch is set up.

In the project root (`Trivex`), run:

```powershell
Copy-Item .env.example .env
```

Open `.env` in VS Code. Replace the username and password placeholders with the SQL username and password assigned to you by the project administrator. Do not use another member's credentials.

- Keep `.env` on your own computer only.
- Never commit or push `.env`.
- `.env.example` is the shared template and must keep placeholder values.
- Never send your password in a group chat or screenshot.

## Part D – Check the local PHP setup

In the VS Code terminal, from the project root:

```powershell
php -v
php -m | findstr /i "pdo_sqlsrv sqlsrv"
```

The second command should list `pdo_sqlsrv` and `sqlsrv`. If PHP is not recognized, or the extensions are missing, ask for setup assistance.

To start the local PHP server:

```powershell
php -S localhost:8000 -t public
```

Then open `http://localhost:8000/` in your browser. Stop the server with `Ctrl+C` in the terminal.

The temporary `public/connection-test.php` is only for local setup testing. It must be removed or protected before public deployment. Do not publish database connection errors or credentials.

## Part E – Normal development workflow

Before starting work:

```powershell
git branch --show-current
git pull
```

Make changes only to the files and features assigned to you. Test your work. Then:

```powershell
git status
git add .
git status
git commit -m "Describe your changes"
git push origin YOUR-BRANCH-NAME
```

Replace `YOUR-BRANCH-NAME` with your own branch name. Before committing, inspect `git status` and make sure `.env` is not listed.

When the project administrator confirms that new shared work has been merged into `main`, update your branch (only when your working tree is clean):

```powershell
git fetch origin
git merge origin/main
git push origin YOUR-BRANCH-NAME
```

When your assigned work is ready, create a Pull Request on GitHub:
- **Base:** `main`
- **Compare:** your assigned branch

Describe what you changed and how you tested it. Wait for another authorized member to review and approve. Do not merge your own Pull Request unless the project administrator specifically authorizes it and repository rules permit it.

## Branch ownership summary

| Member | Assigned branch |
|---|---|
| Member 01 – Public website/authentication | `Public-auth` |
| Member 02 – Core workflow | `Core-workflow` |
| Member 03 – Freelancer module | `Freelancer-module` |
| Member 04 – Client module | `Client-module` |
| Member 05 – Admin module | `Admin-module` |
| Member 06 – Manager module | `Manager-module` |

Each member should follow only their own branch instructions. The five setup processes are independent; do not copy another member's local project folder or `.env` file.
