<?php
/**
 * Analytics Dashboard
 * Displays key metrics and insights from competency assessments
 */

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "university_competency_assessment";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get dashboard metrics
$metrics = array();

// Total Statistics
$result = $conn->query("
    SELECT 
        COUNT(DISTINCT user_id) as total_employees,
        COUNT(DISTINCT session_id) as total_assessments,
        ROUND(AVG(self_rating), 2) as avg_self_rating,
        ROUND(AVG(supervisor_rating), 2) as avg_supervisor_rating
    FROM assessments
");
$metrics['overall'] = $result->fetch_assoc();

// Top Performing Competencies
$result = $conn->query("
    SELECT 
        c.competency_name,
        c.category,
        ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
        COUNT(a.assessment_id) as assessment_count
    FROM assessments a
    JOIN competencies c ON a.competency_id = c.competency_id
    WHERE a.supervisor_rating IS NOT NULL
    GROUP BY c.competency_id
    ORDER BY avg_rating DESC
    LIMIT 5
");
$metrics['top_competencies'] = $result->fetch_all(MYSQLI_ASSOC);

// Competencies Needing Improvement
$result = $conn->query("
    SELECT 
        c.competency_name,
        c.category,
        ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
        COUNT(a.assessment_id) as assessment_count
    FROM assessments a
    JOIN competencies c ON a.competency_id = c.competency_id
    WHERE a.supervisor_rating IS NOT NULL
    GROUP BY c.competency_id
    HAVING avg_rating < 2.5
    ORDER BY avg_rating ASC
    LIMIT 5
");
$metrics['needs_improvement'] = $result->fetch_all(MYSQLI_ASSOC);

// Performance by Position
$result = $conn->query("
    SELECT 
        u.position,
        COUNT(DISTINCT u.user_id) as employee_count,
        ROUND(AVG(a.supervisor_rating), 2) as avg_rating,
        COUNT(a.assessment_id) as total_assessments
    FROM assessments a
    JOIN users u ON a.user_id = u.user_id
    WHERE a.supervisor_rating IS NOT NULL
    GROUP BY u.position
    ORDER BY avg_rating DESC
");
$metrics['by_position'] = $result->fetch_all(MYSQLI_ASSOC);

// Performance by Office/Department
$result = $conn->query("
    SELECT 
        u.office,
        COUNT(DISTINCT u.user_id) as employee_count,
        ROUND(AVG(a.supervisor_rating), 2) as avg_rating
    FROM assessments a
    JOIN users u ON a.user_id = u.user_id
    WHERE a.supervisor_rating IS NOT NULL
    GROUP BY u.office
    ORDER BY avg_rating DESC
");
$metrics['by_office'] = $result->fetch_all(MYSQLI_ASSOC);

// Recent Submissions
$result = $conn->query("
    SELECT 
        CONCAT(u.first_name, ' ', u.last_name) as employee_name,
        u.position,
        s.submission_date,
        COUNT(a.assessment_id) as competencies_rated
    FROM assessment_sessions s
    JOIN users u ON s.user_id = u.user_id
    JOIN assessments a ON s.session_id = a.session_id
    GROUP BY s.session_id
    ORDER BY s.submission_date DESC
    LIMIT 10
");
$metrics['recent_submissions'] = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard - Competency Assessment</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .header h1 {
            color: #333;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
            font-size: 14px;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .metric-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-left: 5px solid #667eea;
        }

        .metric-card.green {
            border-left-color: #10b981;
        }

        .metric-card.blue {
            border-left-color: #3b82f6;
        }

        .metric-card.purple {
            border-left-color: #a855f7;
        }

        .metric-label {
            color: #999;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .metric-value {
            font-size: 32px;
            font-weight: bold;
            color: #333;
        }

        .metric-subtext {
            color: #666;
            font-size: 13px;
            margin-top: 10px;
        }

        .section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .section h2 {
            color: #333;
            margin-bottom: 20px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        thead {
            background-color: #f8f9fa;
        }

        th {
            padding: 12px;
            text-align: left;
            color: #666;
            font-weight: 600;
            border-bottom: 2px solid #e9ecef;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
            color: #333;
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        .rating-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
        }

        .rating-badge.excellent {
            background-color: #d1fae5;
            color: #065f46;
        }

        .rating-badge.good {
            background-color: #bfdbfe;
            color: #1e40af;
        }

        .rating-badge.fair {
            background-color: #fef3c7;
            color: #92400e;
        }

        .rating-badge.needs-improvement {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 20px 0;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .empty-state svg {
            width: 100px;
            height: 100px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .footer {
            text-align: center;
            padding: 20px;
            color: white;
            font-size: 13px;
        }

        a {
            color: #667eea;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        .btn-group {
            margin-bottom: 20px;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            margin-right: 10px;
            background-color: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }

        .btn:hover {
            background-color: #5568d3;
        }

        .btn-secondary {
            background-color: #e9ecef;
            color: #333;
        }

        .btn-secondary:hover {
            background-color: #dee2e6;
        }

        @media print {
            body {
                background: white;
            }
            .btn-group {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📊 Competency Assessment Analytics Dashboard</h1>
            <p>Last Updated: <?php echo date('F d, Y H:i:s'); ?></p>
            <div class="btn-group">
                <button class="btn" onclick="window.print()">🖨️ Print Report</button>
                <button class="btn btn-secondary" onclick="location.href='INDEX.html'">← Back to Home</button>
            </div>
        </div>

        <!-- Key Metrics -->
        <div class="metrics-grid">
            <div class="metric-card green">
                <div class="metric-label">Total Employees Assessed</div>
                <div class="metric-value"><?php echo $metrics['overall']['total_employees'] ?? 0; ?></div>
                <div class="metric-subtext">Active participants</div>
            </div>

            <div class="metric-card blue">
                <div class="metric-label">Total Assessments</div>
                <div class="metric-value"><?php echo $metrics['overall']['total_assessments'] ?? 0; ?></div>
                <div class="metric-subtext">Competencies rated</div>
            </div>

            <div class="metric-card purple">
                <div class="metric-label">Average Self Rating</div>
                <div class="metric-value"><?php echo $metrics['overall']['avg_self_rating'] ?? 'N/A'; ?>/4</div>
                <div class="metric-subtext">Employee perception</div>
            </div>

            <div class="metric-card">
                <div class="metric-label">Average Supervisor Rating</div>
                <div class="metric-value"><?php echo $metrics['overall']['avg_supervisor_rating'] ?? 'N/A'; ?>/4</div>
                <div class="metric-subtext">External evaluation</div>
            </div>
        </div>

        <!-- Top Performing Competencies -->
        <div class="section">
            <h2>🌟 Top Performing Competencies</h2>
            <?php if (!empty($metrics['top_competencies'])): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Competency</th>
                            <th>Category</th>
                            <th>Average Rating</th>
                            <th>Times Assessed</th>
                            <th>Performance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($metrics['top_competencies'] as $comp): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($comp['competency_name']); ?></td>
                                <td><?php echo htmlspecialchars($comp['category']); ?></td>
                                <td><?php echo $comp['avg_rating']; ?>/4</td>
                                <td><?php echo $comp['assessment_count']; ?></td>
                                <td>
                                    <span class="rating-badge excellent">Excellent</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">No assessment data available yet</div>
            <?php endif; ?>
        </div>

        <!-- Competencies Needing Improvement -->
        <div class="section">
            <h2>⚠️ Competencies Needing Improvement</h2>
            <?php if (!empty($metrics['needs_improvement'])): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Competency</th>
                            <th>Category</th>
                            <th>Average Rating</th>
                            <th>Times Assessed</th>
                            <th>Action Needed</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($metrics['needs_improvement'] as $comp): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($comp['competency_name']); ?></td>
                                <td><?php echo htmlspecialchars($comp['category']); ?></td>
                                <td><?php echo $comp['avg_rating']; ?>/4</td>
                                <td><?php echo $comp['assessment_count']; ?></td>
                                <td>
                                    <span class="rating-badge needs-improvement">Training Required</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">All competencies are performing well! 🎉</div>
            <?php endif; ?>
        </div>

        <!-- Performance by Position -->
        <div class="section">
            <h2>📈 Performance by Position Level</h2>
            <?php if (!empty($metrics['by_position'])): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Position</th>
                            <th>Employees</th>
                            <th>Average Rating</th>
                            <th>Total Assessments</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($metrics['by_position'] as $pos): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($pos['position']); ?></td>
                                <td><?php echo $pos['employee_count']; ?></td>
                                <td><?php echo $pos['avg_rating']; ?>/4</td>
                                <td><?php echo $pos['total_assessments']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">No position data available yet</div>
            <?php endif; ?>
        </div>

        <!-- Performance by Office -->
        <div class="section">
            <h2>🏢 Performance by Office/Department</h2>
            <?php if (!empty($metrics['by_office'])): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Office/Department</th>
                            <th>Employees</th>
                            <th>Average Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($metrics['by_office'] as $office): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($office['office']); ?></td>
                                <td><?php echo $office['employee_count']; ?></td>
                                <td><?php echo $office['avg_rating']; ?>/4</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">No office data available yet</div>
            <?php endif; ?>
        </div>

        <!-- Recent Submissions -->
        <div class="section">
            <h2>📅 Recent Assessment Submissions</h2>
            <?php if (!empty($metrics['recent_submissions'])): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Employee Name</th>
                            <th>Position</th>
                            <th>Submission Date</th>
                            <th>Competencies Rated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($metrics['recent_submissions'] as $submission): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($submission['employee_name']); ?></td>
                                <td><?php echo htmlspecialchars($submission['position']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($submission['submission_date'])); ?></td>
                                <td><?php echo $submission['competencies_rated']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">No submissions yet</div>
            <?php endif; ?>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>Competency Assessment Analytics Dashboard | Generated on <?php echo date('F d, Y'); ?></p>
            <p><a href="DATABASE_SETUP_GUIDE.md">View Setup Guide</a> | <a href="http://localhost/phpmyadmin">phpMyAdmin</a></p>
        </div>
    </div>
</body>
</html>
