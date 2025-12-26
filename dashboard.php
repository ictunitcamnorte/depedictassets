<?php
require 'includes/session.php';
// --- COUNT WORKSTATION PROFILES BASED ON LOGIN ---
try {
    if ($userRole === 'admin') {
        $stmtProfiles = $pdo->query("SELECT COUNT(id) AS total FROM `{$DB_ICT}`.workstation_profiles");
        $totalProfiles = $stmtProfiles->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    } else {
        $query = "SELECT COUNT(a.id) AS total FROM depedcn_ict_db.workstation_profiles a WHERE 1=0";
        $params = [];
        if (!empty($userSchool)) {
            $query = "SELECT COUNT(a.id) AS total FROM `{$DB_ICT}`.workstation_profiles a 
                      LEFT JOIN `{$DB_CORE}`.schools s ON a.school_id = s.school_id 
                      WHERE s.name = :school";
            $params['school'] = $userSchool;
        } elseif (!empty($userOffice)) {
            $query = "SELECT COUNT(a.id) AS total FROM `{$DB_ICT}`.workstation_profiles a 
                      LEFT JOIN `{$DB_CORE}`.offices o ON a.office_id = o.office_id 
                      WHERE o.name = :office";
            $params['office'] = $userOffice;
        }
        $stmtProfiles = $pdo->prepare($query);
        $stmtProfiles->execute($params);
        $totalProfiles = $stmtProfiles->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    }
} catch (PDOException $e) {
    $totalProfiles = 0;     
}

// --- COUNT DEPED ASSETS ---
try {
    if ($userRole === 'admin') {
        $stmtAssets = $pdo->query("SELECT COUNT(id) AS total FROM `{$DB_ICT}`.ict_assets");
        $totalAssets = $stmtAssets->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    } else {
        $queryAssets = "SELECT COUNT(a.id) AS total FROM depedcn_ict_db.ict_assets a WHERE 1=0";
        $paramsAssets = [];

        $s_id = $_SESSION['user']['school_id'] ?? null;
        $o_id = $_SESSION['user']['office_id'] ?? null;

        if ($s_id) {
            $queryAssets = "SELECT COUNT(id) AS total FROM `{$DB_ICT}`.ict_assets WHERE school_id = :s_id";
            $paramsAssets['s_id'] = $s_id;
        } elseif ($o_id) {
            $queryAssets = "SELECT COUNT(id) AS total FROM `{$DB_ICT}`.ict_assets WHERE office_id = :o_id";
            $paramsAssets['o_id'] = $o_id;
        }

        $stmtAssets = $pdo->prepare($queryAssets);
        $stmtAssets->execute($paramsAssets);
        $totalAssets = $stmtAssets->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    }
} catch (PDOException $e) {
    $totalAssets = 0;
}

require 'includes/header.php';
?>

<?php
// Determine column width based on role
$colClass = ($userRole === 'admin') ? 'col-md-4' : 'col-md-6';
?>

        <h2 class="mb-4">Dashboard</h2>


        <!-- Cards -->
        <div class="row g-4 mb-4">
            <?php if ($userRole === 'admin'): ?>
            <div class="<?= $colClass ?>">
                <a href="profile_main.php" class="text-decoration-none">
                    <div class="card-stat card-blue">
                        <i class="bi bi-pc-display card-icon"></i>
                        <div class="card-title">Workstation Profiles</div>
                        <h2><?= $totalProfiles ?></h2>
                    </div>
                </a>
            </div>
            <?php endif; ?>
            <div class="<?= $colClass ?>">
                <a href="assets_view.php" class="text-decoration-none">
                    <div class="card-stat card-green">
                        <i class="bi bi-box-seam card-icon"></i>
                        <div class="card-title">Total Assets</div>
                        <h2><?= $totalAssets ?></h2>
                    </div>
                </a>
            </div>
            <div class="<?= $colClass ?>">
                <a href="internet_connections.php" class="text-decoration-none">
                    <div class="card-stat card-yellow">
                        <i class="bi bi-wifi card-icon"></i>
                        <div class="card-title">Internet Connections</div>
                        <h2>1</h2>
                    </div>
                </a>
            </div>
        </div>

        <!-- Recent Activities -->
        <h4 class="mb-4">Recent Activities</h4>
        <div class="row g-3 mb-3">
            
            <?php if ($userRole === 'admin'): ?>
            <!-- Recent Workstation Profiles (Admin Only) -->
            <div class="<?= $colClass ?>">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white border-0 fw-bold">
                        <i class="bi bi-pc-display me-2 text-primary"></i>Profiles
                    </div>
                    <?php
                    $recentProfiles = [];
                    try {
                        $sqlProfiles = "SELECT 
                                            a.id, 
                                            a.head_id, 
                                            s.name AS school_name, 
                                            o.name AS office_name,
                                            IFNULL(a.updated_at, a.created_at) as latest_date
                                        FROM `{$DB_ICT}`.workstation_profiles a
                                        LEFT JOIN `{$DB_CORE}`.schools s ON a.school_id = s.school_id
                                        LEFT JOIN `{$DB_CORE}`.offices o ON a.office_id = o.office_id
                                        ORDER BY latest_date DESC 
                                        LIMIT 4";
                        
                        $stmtRP = $pdo->query($sqlProfiles);
                        $recentProfiles = $stmtRP->fetchAll(PDO::FETCH_ASSOC);
                    } catch (PDOException $e) {
                        $recentProfiles = [];
                    }
                    ?>
                    <div class="list-group list-group-flush flex-grow-1">
                        <?php if(!empty($recentProfiles)): ?>
                            <?php foreach($recentProfiles as $rp): ?>
                                <div class="list-group-item border-0 d-flex align-items-center">
                                    <a href="profile_view.php?id=<?= $rp['id'] ?>&origin=dashboard" class="btn btn-sm btn-primary rounded-pill me-3">View</a>
                                    <div class="flex-grow-1 min-width-0">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1 text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($rp['head_id'] ?? '') ?>">
                                                <?= htmlspecialchars($rp['head_id'] ?? 'Unknown Head') ?>
                                            </h6>
                                            <small class="text-muted">
                                                <?= !empty($rp['latest_date']) ? date('M d', strtotime($rp['latest_date'])) : 'Recent' ?>
                                            </small>
                                        </div>
                                        <small class="text-muted d-block text-truncate">
                                            <?= htmlspecialchars($rp['school_name'] ?? $rp['office_name'] ?? 'N/A') ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                             <div class="list-group-item border-0 text-muted">No recent profiles found.</div>
                        <?php endif; ?>
                    </div>
                    <!-- Footer with More Button -->
                    <div class="card-footer bg-white border-0 text-center">
                         <a href="profile_main.php" class="btn btn-outline-primary btn-sm w-100">See More</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <!-- Recent Assets -->
            <div class="<?= $colClass ?>">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white border-0 fw-bold">
                        <i class="bi bi-box-seam me-2 text-success"></i>Assets
                    </div>
                    <?php
                    $recentAssets = [];
                    try {
                        $queryRecent = "";
                        $paramsRecent = [];
                        
                        // Reuse logic from counting assets for filtering
                        $s_id = $_SESSION['user']['school_id'] ?? null;
                        $o_id = $_SESSION['user']['office_id'] ?? null;

                        if ($userRole === 'admin') {
                            $queryRecent = "SELECT asset_name, serial_number, IFNULL(updated_at, created_at) as latest_date, id 
                                          FROM `{$DB_ICT}`.ict_assets 
                                          ORDER BY latest_date DESC LIMIT 4";
                        } elseif ($s_id) {
                            $queryRecent = "SELECT asset_name, serial_number, IFNULL(updated_at, created_at) as latest_date, id 
                                          FROM `{$DB_ICT}`.ict_assets 
                                          WHERE school_id = :s_id 
                                          ORDER BY latest_date DESC LIMIT 4";
                            $paramsRecent['s_id'] = $s_id;
                        } elseif ($o_id) {
                            $queryRecent = "SELECT asset_name, serial_number, IFNULL(updated_at, created_at) as latest_date, id 
                                          FROM `{$DB_ICT}`.ict_assets 
                                          WHERE office_id = :o_id 
                                          ORDER BY latest_date DESC LIMIT 4";
                            $paramsRecent['o_id'] = $o_id;
                        }

                        if ($queryRecent) {
                            $stmtRA = $pdo->prepare($queryRecent);
                            $stmtRA->execute($paramsRecent);
                            $recentAssets = $stmtRA->fetchAll(PDO::FETCH_ASSOC);
                        }
                    } catch (PDOException $e) {
                        // Silent fail or log
                    }
                    ?>
                    <div class="list-group list-group-flush flex-grow-1">
                        <?php if (empty($recentAssets)): ?>
                            <div class="list-group-item border-0 text-muted">No recent assets found.</div>
                        <?php else: ?>
                            <?php foreach ($recentAssets as $ra): ?>
                                <div class="list-group-item border-0 d-flex align-items-center">
                                    <a href="assets_view.php?page=view&id=<?= $ra['id'] ?>" class="btn btn-sm btn-success rounded-pill me-3">View</a>
                                    <div class="flex-grow-1 min-width-0">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1 text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($ra['asset_name'] ?? '') ?>">
                                                <?= htmlspecialchars($ra['asset_name'] ?? 'Unknown Item') ?>
                                            </h6>
                                            <small class="text-muted">
                                                <?= !empty($ra['latest_date']) ? date('M d', strtotime($ra['latest_date'])) : 'Recent' ?>
                                            </small>
                                        </div>
                                        <small class="text-muted">Serial Number: <?= htmlspecialchars($ra['serial_number'] ?? 'N/A') ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <!-- Footer with More Button -->
                    <div class="card-footer bg-white border-0 text-center">
                         <a href="assets_view.php" class="btn btn-outline-success btn-sm w-100">See More</a>
                    </div>
                </div>
            </div>

            <!-- Internet Connections Placeholder -->
             <div class="<?= $colClass ?>">
                <div class="card shadow-sm border-0 h-100" style="opacity: 0.7;">
                    <div class="card-header bg-white border-0 fw-bold">
                        <i class="bi bi-wifi me-2 text-warning"></i>Internet Connections
                    </div>
                    <div class="card-body d-flex flex-column align-items-center justify-content-center py-5 text-muted">
                        <i class="bi bi-cone-striped fs-1 mb-2"></i>
                        <small>Coming Soon</small>
                    </div>
                </div>
            </div>

        </div>
        

<?php require 'includes/footer.php'; ?>
