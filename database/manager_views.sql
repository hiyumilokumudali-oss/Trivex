-- Manager Module Views
CREATE OR ALTER VIEW dbo.vw_ManagerDashboardKpis AS
SELECT
    (SELECT COUNT(*) FROM dbo.Users) AS total_users,
    (SELECT COUNT(*) FROM dbo.Projects) AS total_projects,
    (SELECT COUNT(*) FROM dbo.Projects WHERE Status = N'Open') AS open_projects,
    (SELECT COUNT(*) FROM dbo.Projects WHERE Status IN (N'In Progress', N'Submitted', N'Revision Requested', N'Approved')) AS active_projects,
    (SELECT COUNT(*) FROM dbo.Projects WHERE Status = N'Completed') AS completed_projects,
    (SELECT COUNT(*) FROM dbo.Proposals) AS total_proposals,
    (SELECT COALESCE(SUM(Amount), 0) FROM dbo.Payments WHERE PaymentStatus = N'Completed') AS demo_revenue;
GO

CREATE OR ALTER VIEW dbo.vw_ManagerProjectsByStatus AS
SELECT
    Status,
    COUNT(*) AS ProjectCount,
    COALESCE(SUM(COALESCE(MaxBudget, MinBudget, 0)), 0) AS DemoBudget
FROM dbo.Projects
GROUP BY Status;
GO
