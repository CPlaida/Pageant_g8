<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Contestant.php';

// Check if user is logged in and is judge
if (!is_logged_in() || $_SESSION['user_role'] !== 'judge') {
    header('Location: ../auth/login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();
$contestant = new Contestant($db);

// Get judge ID
$judge_id = $_SESSION['user_id'];

// Get all qualified contestants
$contestants = $contestant->getAll('qualified');

// Get system settings
$settings_query = "SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('system_name', 'primary_color', 'secondary_color')";
$settings_stmt = $db->prepare($settings_query);
$settings_stmt->execute();
$settings = [];
while ($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$system_name = $settings['system_name'] ?? 'Pageant Management System';
$primary_color = $settings['primary_color'] ?? '#667eea';
$secondary_color = $settings['secondary_color'] ?? '#764ba2';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Contestants - <?php echo htmlspecialchars($system_name); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: <?php echo $primary_color; ?>;
            --secondary-color: <?php echo $secondary_color; ?>;
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 20px 0;
        }
        
        .contestant-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .contestant-card:hover {
            transform: translateY(-5px);
        }
        
        .contestant-photo {
            width: 100%;
            height: 250px;
            object-fit: cover;
        }
        
        .contestant-number {
            position: absolute;
            top: 10px;
            left: 10px;
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: bold;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 10px;
        }
        
        .nav-tabs .nav-link {
            border-radius: 10px 10px 0 0;
        }
        
        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-color: var(--primary-color);
        }
        
        .search-box {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .info-item {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        
        .info-label {
            font-weight: bold;
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-users me-2"></i>View Contestants</h2>
                    <p class="mb-0">Get to know the contestants you'll be scoring</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="dashboard.php" class="btn btn-outline-light me-2">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                    <a href="../auth/logout.php" class="btn btn-outline-light">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container mt-4">
        <!-- Search and Filter -->
        <div class="search-box">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" id="searchInput" placeholder="Search contestants by name, number, or hometown...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="sortSelect">
                        <option value="number">Sort by Number</option>
                        <option value="name">Sort by Name</option>
                        <option value="age">Sort by Age</option>
                        <option value="hometown">Sort by Hometown</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="text-end">
                        <span class="badge bg-primary fs-6">
                            <i class="fas fa-users me-1"></i>
                            <span id="contestantCount"><?php echo count($contestants); ?></span> Contestants
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs mb-4" id="viewTabs">
            <li class="nav-item">
                <a class="nav-link active" data-bs-toggle="tab" href="#gridView">
                    <i class="fas fa-th me-2"></i>Grid View
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#listView">
                    <i class="fas fa-list me-2"></i>List View
                </a>
            </li>
        </ul>
        
        <div class="tab-content">
            <!-- Grid View -->
            <div class="tab-pane fade show active" id="gridView">
                <div class="row" id="contestantGrid">
                    <?php if (!empty($contestants)): ?>
                        <?php foreach ($contestants as $cont): ?>
                            <div class="col-lg-4 col-md-6 contestant-item" 
                                 data-name="<?php echo strtolower($cont['first_name'] . ' ' . $cont['last_name']); ?>"
                                 data-number="<?php echo $cont['contestant_number']; ?>"
                                 data-hometown="<?php echo strtolower($cont['hometown'] ?? ''); ?>"
                                 data-age="<?php echo $cont['age'] ?? 0; ?>">
                                <div class="contestant-card">
                                    <div class="position-relative">
                                        <?php if ($cont['profile_photo']): ?>
                                            <img src="../uploads/profiles/<?php echo htmlspecialchars($cont['profile_photo']); ?>" 
                                                 alt="Contestant Photo" class="contestant-photo">
                                        <?php else: ?>
                                            <div class="contestant-photo bg-light d-flex align-items-center justify-content-center">
                                                <i class="fas fa-user fa-4x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="contestant-number">#<?php echo $cont['contestant_number']; ?></div>
                                    </div>
                                    
                                    <div class="card-body">
                                        <h5 class="card-title text-center">
                                            <?php echo htmlspecialchars($cont['first_name'] . ' ' . $cont['last_name']); ?>
                                        </h5>
                                        
                                        <div class="row text-center mb-3">
                                            <div class="col-4">
                                                <small class="text-muted">Age</small>
                                                <div class="fw-bold"><?php echo $cont['age'] ?? 'N/A'; ?></div>
                                            </div>
                                            <div class="col-8">
                                                <small class="text-muted">Hometown</small>
                                                <div class="fw-bold"><?php echo htmlspecialchars($cont['hometown'] ?? 'N/A'); ?></div>
                                            </div>
                                        </div>
                                        
                                        <button class="btn btn-primary w-100" onclick="viewDetails(<?php echo $cont['id']; ?>)">
                                            <i class="fas fa-eye me-2"></i>View Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5>No qualified contestants found</h5>
                            <p class="text-muted">Please contact the administrator.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- List View -->
            <div class="tab-pane fade" id="listView">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="contestantTable">
                                <thead>
                                    <tr>
                                        <th>Photo</th>
                                        <th>Number</th>
                                        <th>Name</th>
                                        <th>Age</th>
                                        <th>Hometown</th>
                                        <th>Occupation</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($contestants as $cont): ?>
                                        <tr class="contestant-row"
                                            data-name="<?php echo strtolower($cont['first_name'] . ' ' . $cont['last_name']); ?>"
                                            data-number="<?php echo $cont['contestant_number']; ?>"
                                            data-hometown="<?php echo strtolower($cont['hometown'] ?? ''); ?>"
                                            data-age="<?php echo $cont['age'] ?? 0; ?>">
                                            <td>
                                                <?php if ($cont['profile_photo']): ?>
                                                    <img src="../uploads/profiles/<?php echo htmlspecialchars($cont['profile_photo']); ?>" 
                                                         class="rounded-circle" width="50" height="50" style="object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" 
                                                         style="width: 50px; height: 50px;">
                                                        <i class="fas fa-user text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td><strong>#<?php echo $cont['contestant_number']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($cont['first_name'] . ' ' . $cont['last_name']); ?></td>
                                            <td><?php echo $cont['age'] ?? 'N/A'; ?></td>
                                            <td><?php echo htmlspecialchars($cont['hometown'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($cont['occupation'] ?? 'N/A'); ?></td>
                                            <td>
                                                <button class="btn btn-primary btn-sm" onclick="viewDetails(<?php echo $cont['id']; ?>)">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contestant Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Contestant Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalContent">
                    <!-- Content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="dashboard.php" class="btn btn-primary">
                        <i class="fas fa-gavel me-2"></i>Go to Scoring
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            filterContestants(searchTerm);
        });
        
        // Sort functionality
        document.getElementById('sortSelect').addEventListener('change', function() {
            sortContestants(this.value);
        });
        
        function filterContestants(searchTerm) {
            const items = document.querySelectorAll('.contestant-item, .contestant-row');
            let visibleCount = 0;
            
            items.forEach(item => {
                const name = item.dataset.name || '';
                const number = item.dataset.number || '';
                const hometown = item.dataset.hometown || '';
                
                const matches = name.includes(searchTerm) || 
                               number.includes(searchTerm) || 
                               hometown.includes(searchTerm);
                
                if (matches) {
                    item.style.display = '';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });
            
            document.getElementById('contestantCount').textContent = visibleCount;
        }
        
        function sortContestants(sortBy) {
            const gridContainer = document.getElementById('contestantGrid');
            const tableBody = document.querySelector('#contestantTable tbody');
            
            // Sort grid items
            const gridItems = Array.from(document.querySelectorAll('.contestant-item'));
            const tableRows = Array.from(document.querySelectorAll('.contestant-row'));
            
            const sortFunction = (a, b) => {
                let aVal, bVal;
                
                switch(sortBy) {
                    case 'number':
                        aVal = parseInt(a.dataset.number);
                        bVal = parseInt(b.dataset.number);
                        break;
                    case 'name':
                        aVal = a.dataset.name;
                        bVal = b.dataset.name;
                        break;
                    case 'age':
                        aVal = parseInt(a.dataset.age) || 0;
                        bVal = parseInt(b.dataset.age) || 0;
                        break;
                    case 'hometown':
                        aVal = a.dataset.hometown;
                        bVal = b.dataset.hometown;
                        break;
                    default:
                        return 0;
                }
                
                if (typeof aVal === 'string') {
                    return aVal.localeCompare(bVal);
                }
                return aVal - bVal;
            };
            
            // Sort and reappend grid items
            gridItems.sort(sortFunction).forEach(item => {
                gridContainer.appendChild(item);
            });
            
            // Sort and reappend table rows
            tableRows.sort(sortFunction).forEach(row => {
                tableBody.appendChild(row);
            });
        }
        
        function viewDetails(contestantId) {
            // Load contestant details via AJAX
            fetch(`api/get_contestant_details.php?id=${contestantId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayContestantDetails(data.contestant);
                    } else {
                        alert('Error loading contestant details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading contestant details');
                });
        }
        
        function displayContestantDetails(contestant) {
            const modalContent = document.getElementById('modalContent');
            
            modalContent.innerHTML = `
                <div class="row">
                    <div class="col-md-4 text-center">
                        ${contestant.profile_photo ? 
                            `<img src="../uploads/profiles/${contestant.profile_photo}" class="img-fluid rounded" style="max-height: 300px;">` :
                            `<div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 300px;">
                                <i class="fas fa-user fa-4x text-muted"></i>
                            </div>`
                        }
                        <h4 class="mt-3">#${contestant.contestant_number}</h4>
                    </div>
                    <div class="col-md-8">
                        <h3>${contestant.first_name} ${contestant.last_name}</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Age</div>
                                    <div>${contestant.age || 'N/A'}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Height</div>
                                    <div>${contestant.height || 'N/A'}</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Hometown</div>
                                    <div>${contestant.hometown || 'N/A'}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <div class="info-label">Occupation</div>
                                    <div>${contestant.occupation || 'N/A'}</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Education</div>
                            <div>${contestant.education || 'N/A'}</div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Hobbies & Interests</div>
                            <div>${contestant.hobbies || 'N/A'}</div>
                        </div>
                        
                        ${contestant.bio ? `
                            <div class="info-item">
                                <div class="info-label">Biography</div>
                                <div>${contestant.bio}</div>
                            </div>
                        ` : ''}
                    </div>
                </div>
            `;
            
            new bootstrap.Modal(document.getElementById('detailsModal')).show();
        }
    </script>
</body>
</html>
