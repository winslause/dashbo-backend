<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'get_dashboard':
        try {
            // Materials count
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM materials");
            $materials_count = $stmt->fetch()['count'];

            // Workers today
            $today = date('D');
            $day_map = ['Mon' => 'mon', 'Tue' => 'tue', 'Wed' => 'wed', 'Thu' => 'thu', 'Fri' => 'fri', 'Sat' => 'sat', 'Sun' => 'sun'];
            $day = $day_map[$today] ?? 'mon';
            $stmt = $pdo->query("SELECT worker_type, COUNT(*) as count FROM workers WHERE $day = 1 GROUP BY worker_type");
            $workers = $stmt->fetchAll();
            $fundi_count = 0;
            $casual_count = 0;
            foreach ($workers as $w) {
                if ($w['worker_type'] === 'fundi') $fundi_count = $w['count'];
                elseif ($w['worker_type'] === 'casual') $casual_count = $w['count'];
            }
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM workers WHERE worker_type = 'fundi'");
            $total_fundi = $stmt->fetch()['count'];
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM workers WHERE worker_type = 'casual'");
            $total_casual = $stmt->fetch()['count'];
            $workers_today = "$fundi_count/$total_fundi, $casual_count/$total_casual";

            // Weekly expenditure (Monday to Sunday, only paid payments)
            $week_start = date('Y-m-d', strtotime('monday this week'));
            $week_end = date('Y-m-d', strtotime('sunday this week'));
            $stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM payments WHERE payment_date >= ? AND payment_date <= ? AND payment_status = 'paid'");
            $stmt->execute([$week_start, $week_end]);
            $weekly_expenditure = $stmt->fetch()['total'] ?? 0;

            // Project progress
            $stmt = $pdo->query("SELECT AVG(percentage) as avg_progress FROM progress");
            $project_progress = round($stmt->fetch()['avg_progress'] ?? 0);

            echo json_encode([
                'success' => true,
                'materials_count' => $materials_count,
                'workers_today' => $workers_today,
                'weekly_expenditure' => $weekly_expenditure,
                'project_progress' => $project_progress
            ]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_materials':
        try {
            $stmt = $pdo->query("SELECT * FROM materials ORDER BY created_at DESC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_material':
        try {
            $id = $_POST['id'] ?? 0;
            $stmt = $pdo->prepare("SELECT * FROM materials WHERE id = ?");
            $stmt->execute([$id]);
            $data = $stmt->fetch();
            echo json_encode(['success' => !!$data, 'data' => $data ?: null, 'message' => $data ? '' : 'Material not found']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'add_material':
        try {
            $stmt = $pdo->prepare("INSERT INTO materials (material_name, quantity_delivered, quantity_used, unit, delivery_date, depletion_date) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['material_name'] ?? '',
                $_POST['quantity_delivered'] ?? 0,
                $_POST['quantity_used'] ?? 0,
                $_POST['unit'] ?? '',
                $_POST['delivery_date'] ?? null,
                $_POST['depletion_date'] ?: null
            ]);
            $material_id = $pdo->lastInsertId();
            if (isset($_POST['quantity_used']) && $_POST['quantity_used'] > 0) {
                $stmt = $pdo->prepare("INSERT INTO material_usage (material_id, usage_date, quantity_used) VALUES (?, ?, ?)");
                $stmt->execute([$material_id, $_POST['delivery_date'] ?? date('Y-m-d'), $_POST['quantity_used']]);
            }
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'update_material':
        try {
            $stmt = $pdo->prepare("UPDATE materials SET material_name = ?, quantity_delivered = ?, quantity_used = ?, unit = ?, delivery_date = ?, depletion_date = ? WHERE id = ?");
            $stmt->execute([
                $_POST['material_name'] ?? '',
                $_POST['quantity_delivered'] ?? 0,
                $_POST['quantity_used'] ?? 0,
                $_POST['unit'] ?? '',
                $_POST['delivery_date'] ?? null,
                $_POST['depletion_date'] ?: null,
                $_POST['material_id'] ?? 0
            ]);
            if (isset($_POST['quantity_used']) && $_POST['quantity_used'] > 0) {
                $stmt = $pdo->prepare("INSERT INTO material_usage (material_id, usage_date, quantity_used) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity_used = ?");
                $stmt->execute([
                    $_POST['material_id'],
                    $_POST['delivery_date'] ?? date('Y-m-d'),
                    $_POST['quantity_used'],
                    $_POST['quantity_used']
                ]);
            }
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'delete_material':
        try {
            $stmt = $pdo->prepare("DELETE FROM materials WHERE id = ?");
            $stmt->execute([$_POST['id'] ?? 0]);
            echo json_encode(['success' => $stmt->rowCount() > 0]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_material_usage':
        try {
            $stmt = $pdo->query("SELECT mu.*, m.material_name FROM material_usage mu JOIN materials m ON mu.material_id = m.id ORDER BY mu.usage_date DESC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_workers':
        try {
            $stmt = $pdo->query("SELECT * FROM workers ORDER BY worker_name");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_worker':
        try {
            $id = $_POST['id'] ?? 0;
            $stmt = $pdo->prepare("SELECT * FROM workers WHERE id = ?");
            $stmt->execute([$id]);
            $data = $stmt->fetch();
            echo json_encode(['success' => !!$data, 'data' => $data ?: null, 'message' => $data ? '' : 'Worker not found']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'add_worker':
        try {
            $stmt = $pdo->prepare("INSERT INTO workers (worker_name, worker_type) VALUES (?, ?)");
            $stmt->execute([$_POST['worker_name'] ?? '', $_POST['worker_type'] ?? 'casual']);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'update_worker':
        try {
            $stmt = $pdo->prepare("UPDATE workers SET worker_name = ?, worker_type = ? WHERE id = ?");
            $stmt->execute([$_POST['worker_name'] ?? '', $_POST['worker_type'] ?? 'casual', $_POST['worker_id'] ?? 0]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'delete_worker':
        try {
            $stmt = $pdo->prepare("DELETE FROM workers WHERE id = ?");
            $stmt->execute([$_POST['id'] ?? 0]);
            // Delete associated payments
            $stmt = $pdo->prepare("DELETE FROM payments WHERE worker_id = ?");
            $stmt->execute([$_POST['id'] ?? 0]);
            echo json_encode(['success' => $stmt->rowCount() >= 0]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'update_attendance':
        try {
            $day = $_POST['day'] ?? '';
            if (!in_array($day, ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid day']);
                exit;
            }
            $worker_id = $_POST['worker_id'] ?? 0;
            $checked = $_POST['checked'] ?? 0;
            $stmt = $pdo->prepare("UPDATE workers SET $day = ? WHERE id = ?");
            $stmt->execute([$checked, $worker_id]);

            // Update or insert payment record for the worker
            $stmt = $pdo->query("SELECT fundi_daily_rate, casual_daily_rate FROM settings LIMIT 1");
            $settings = $stmt->fetch();
            $fundi_rate = $settings['fundi_daily_rate'] ?? 1500.00;
            $casual_rate = $settings['casual_daily_rate'] ?? 1000.00;

            $stmt = $pdo->prepare("SELECT worker_type, mon, tue, wed, thu, fri, sat, sun FROM workers WHERE id = ?");
            $stmt->execute([$worker_id]);
            $worker = $stmt->fetch();
            if (!$worker) {
                echo json_encode(['success' => false, 'message' => 'Worker not found']);
                exit;
            }

            $rate = $worker['worker_type'] === 'fundi' ? $fundi_rate : $casual_rate;
            $days = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
            $day_names = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            $daily_payments = [];
            $total_amount = 0;
            foreach ($days as $index => $d) {
                $amount = $worker[$d] ? $rate : 0;
                $daily_payments[$day_names[$index]] = $amount;
                $total_amount += $amount;
            }

            $stmt = $pdo->prepare("SELECT id FROM payments WHERE worker_id = ? AND payment_date = ?");
            $stmt->execute([$worker_id, date('Y-m-d')]);
            $payment = $stmt->fetch();

            if ($payment) {
                $stmt = $pdo->prepare("UPDATE payments SET daily_payments = ?, total_amount = ?, payment_status = 'pending' WHERE id = ?");
                $stmt->execute([json_encode($daily_payments), $total_amount, $payment['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO payments (worker_id, worker_name, worker_type, payment_date, daily_payments, total_amount, payment_status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([
                    $worker_id,
                    $worker['worker_name'],
                    $worker['worker_type'],
                    date('Y-m-d'),
                    json_encode($daily_payments),
                    $total_amount
                ]);
            }

            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_payments':
        try {
            $stmt = $pdo->query("SELECT p.*, w.worker_name, w.worker_type FROM payments p LEFT JOIN workers w ON p.worker_id = w.id ORDER BY p.payment_date DESC");
            $payments = $stmt->fetchAll();
            $day_names = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            $daily_totals = array_fill_keys($day_names, 0);

            foreach ($payments as &$payment) {
                $payment['daily_payments'] = $payment['daily_payments'] ? json_decode($payment['daily_payments'], true) : array_fill_keys($day_names, 0);
                foreach ($day_names as $day) {
                    $daily_totals[$day] += $payment['daily_payments'][$day] ?? 0;
                }
                // Ensure payment_status is either 'paid' or 'pending'
                $payment['payment_status'] = in_array($payment['payment_status'], ['paid', 'pending']) ? $payment['payment_status'] : 'pending';
            }

            echo json_encode([
                'success' => true,
                'data' => $payments,
                'daily_totals' => $daily_totals
            ]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_payment':
        try {
            $id = $_POST['id'] ?? 0;
            $stmt = $pdo->prepare("SELECT p.*, w.worker_name, w.worker_type FROM payments p LEFT JOIN workers w ON p.worker_id = w.id WHERE p.id = ?");
            $stmt->execute([$id]);
            $data = $stmt->fetch();
            if ($data) {
                $data['daily_payments'] = $data['daily_payments'] ? json_decode($data['daily_payments'], true) : array_fill_keys(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], 0);
                $data['payment_status'] = in_array($data['payment_status'], ['paid', 'pending']) ? $data['payment_status'] : 'pending';
            }
            echo json_encode(['success' => !!$data, 'data' => $data ?: null, 'message' => $data ? '' : 'Payment not found']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'add_payment':
        try {
            $day_names = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            $daily_payments = array_fill_keys($day_names, 0);
            $daily_payments[$_POST['payment_date'] ? date('l', strtotime($_POST['payment_date'])) : date('l')] = floatval($_POST['payment_amount'] ?? 0);

            $stmt = $pdo->prepare("INSERT INTO payments (payment_date, payment_description, worker_type, payment_amount, payment_recipient, payment_status, daily_payments, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['payment_date'] ?? date('Y-m-d'),
                $_POST['payment_description'] ?? '',
                $_POST['worker_type'] ?? '',
                $_POST['payment_amount'] ?? 0,
                $_POST['payment_recipient'] ?? '',
                $_POST['payment_status'] ?? 'pending',
                json_encode($daily_payments),
                $_POST['payment_amount'] ?? 0
            ]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'update_payment':
        try {
            $id = $_POST['payment_id'] ?? 0;
            $stmt = $pdo->prepare("SELECT worker_id, daily_payments FROM payments WHERE id = ?");
            $stmt->execute([$id]);
            $payment = $stmt->fetch();

            if ($payment['worker_id']) {
                // Worker-based payment: only update payment_status
                $stmt = $pdo->prepare("UPDATE payments SET payment_status = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['payment_status'] ?? 'pending',
                    $id
                ]);
            } else {
                // Manual payment: update all fields
                $day_names = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                $daily_payments = array_fill_keys($day_names, 0);
                $daily_payments[$_POST['payment_date'] ? date('l', strtotime($_POST['payment_date'])) : date('l')] = floatval($_POST['payment_amount'] ?? 0);

                $stmt = $pdo->prepare("UPDATE payments SET payment_date = ?, payment_description = ?, worker_type = ?, payment_amount = ?, payment_recipient = ?, payment_status = ?, daily_payments = ?, total_amount = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['payment_date'] ?? date('Y-m-d'),
                    $_POST['payment_description'] ?? '',
                    $_POST['worker_type'] ?? '',
                    $_POST['payment_amount'] ?? 0,
                    $_POST['payment_recipient'] ?? '',
                    $_POST['payment_status'] ?? 'pending',
                    json_encode($daily_payments),
                    $_POST['payment_amount'] ?? 0,
                    $id
                ]);
            }
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'delete_payment':
        try {
            $stmt = $pdo->prepare("DELETE FROM payments WHERE id = ?");
            $stmt->execute([$_POST['id'] ?? 0]);
            echo json_encode(['success' => $stmt->rowCount() > 0]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'clear_paid_payments':
        try {
            // Delete paid payments
            $stmt = $pdo->prepare("DELETE FROM payments WHERE payment_status = 'paid'");
            $stmt->execute();

            // Reset worker attendance
            $stmt = $pdo->prepare("UPDATE workers SET mon = 0, tue = 0, wed = 0, thu = 0, fri = 0, sat = 0, sun = 0");
            $stmt->execute();

            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_progress':
        try {
            $stmt = $pdo->query("SELECT * FROM progress ORDER BY progress_date DESC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'add_progress':
        try {
            $stmt = $pdo->prepare("INSERT INTO progress (progress_date, milestone, percentage, notes) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $_POST['progress_date'] ?? date('Y-m-d'),
                $_POST['progress_milestone'] ?? '',
                $_POST['progress_percentage'] ?? 0,
                $_POST['progress_notes'] ?? ''
            ]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'update_progress':
        try {
            $stmt = $pdo->prepare("UPDATE progress SET progress_date = ?, milestone = ?, percentage = ?, notes = ? WHERE id = ?");
            $stmt->execute([
                $_POST['progress_date'] ?? date('Y-m-d'),
                $_POST['progress_milestone'] ?? '',
                $_POST['progress_percentage'] ?? 0,
                $_POST['progress_notes'] ?? '',
                $_POST['progress_id'] ?? 0
            ]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_weather':
        try {
            $stmt = $pdo->prepare("SELECT * FROM weather WHERE weather_date = ?");
            $stmt->execute([date('Y-m-d')]);
            $today = $stmt->fetch();
            $stmt = $pdo->prepare("SELECT * FROM weather WHERE weather_date >= ? AND weather_date <= ? ORDER BY weather_date");
            $stmt->execute([date('Y-m-d'), date('Y-m-d', strtotime('+6 days'))]);
            $forecast = $stmt->fetchAll();
            echo json_encode(['success' => true, 'today' => $today ?: [], 'forecast' => $forecast]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'add_weather':
        try {
            $stmt = $pdo->prepare("INSERT INTO weather (weather_date, weather_condition, weather_temperature, weather_effect) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE weather_condition = ?, weather_temperature = ?, weather_effect = ?");
            $stmt->execute([
                $_POST['weather_date'] ?? date('Y-m-d'),
                $_POST['weather_condition'] ?? 'sunny',
                $_POST['weather_temperature'] ?? 0,
                $_POST['weather_effect'] ?? '',
                $_POST['weather_condition'] ?? 'sunny',
                $_POST['weather_temperature'] ?? 0,
                $_POST['weather_effect'] ?? ''
            ]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'update_weather':
        try {
            $stmt = $pdo->prepare("UPDATE weather SET weather_condition = ?, weather_temperature = ?, weather_effect = ? WHERE weather_date = ?");
            $stmt->execute([
                $_POST['weather_condition'] ?? 'sunny',
                $_POST['weather_temperature'] ?? 0,
                $_POST['weather_effect'] ?? '',
                $_POST['weather_date'] ?? date('Y-m-d')
            ]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_crew':
        try {
            $stmt = $pdo->query("SELECT * FROM site_crew ORDER BY role, name");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_crew_member':
        try {
            $id = $_POST['id'] ?? 0;
            $stmt = $pdo->prepare("SELECT * FROM site_crew WHERE id = ?");
            $stmt->execute([$id]);
            $data = $stmt->fetch();
            echo json_encode(['success' => !!$data, 'data' => $data ?: null, 'message' => $data ? '' : 'Crew member not found']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

case 'add_crew':
    try {
        $image_path = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
                chmod($upload_dir, 0755);
            }
            $filename = uniqid() . '_' . basename($_FILES['image']['name']);
            $image_path = $upload_dir . $filename;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
                throw new Exception('Failed to move uploaded file');
            }
            chmod($image_path, 0644);
            $image_path = $filename; // Store only the filename in the database
        }
        $stmt = $pdo->prepare("INSERT INTO site_crew (name, role, email, phone, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['name'] ?? '',
            $_POST['role'] ?? 'other',
            $_POST['email'] ?: null,
            $_POST['phone'] ?: null,
            $image_path
        ]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error adding crew: ' . $e->getMessage()]);
    }
    break;

case 'update_crew':
    try {
        $image_path = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
                chmod($upload_dir, 0755);
            }
            $filename = uniqid() . '_' . basename($_FILES['image']['name']);
            $image_path = $upload_dir . $filename;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
                throw new Exception('Failed to move uploaded file');
            }
            chmod($image_path, 0644);
            $image_path = $filename; // Store only the filename in the database
        }
        $query = "UPDATE site_crew SET name = ?, role = ?, email = ?, phone = ?" . ($image_path ? ", image = ?" : "") . " WHERE id = ?";
        $params = [$_POST['name'] ?? '', $_POST['role'] ?? 'other', $_POST['email'] ?: null, $_POST['phone'] ?: null];
        if ($image_path) $params[] = $image_path;
        $params[] = $_POST['crew_id'] ?? 0;
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating crew: ' . $e->getMessage()]);
    }
    break;

case 'delete_crew':
    try {
        $stmt = $pdo->prepare("SELECT image FROM site_crew WHERE id = ?");
        $stmt->execute([$_POST['id'] ?? 0]);
        $image = $stmt->fetch()['image'];
        if ($image && file_exists("uploads/$image")) {
            unlink("uploads/$image");
        }
        $stmt = $pdo->prepare("DELETE FROM site_crew WHERE id = ?");
        $stmt->execute([$_POST['id'] ?? 0]);
        echo json_encode(['success' => $stmt->rowCount() > 0]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    break;

    case 'get_users':
        try {
            $stmt = $pdo->query("SELECT id, username FROM users ORDER BY username");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_user':
        try {
            $id = $_POST['id'] ?? 0;
            $stmt = $pdo->prepare("SELECT id, username FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $data = $stmt->fetch();
            echo json_encode(['success' => !!$data, 'data' => $data ?: null, 'message' => $data ? '' : 'User not found']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'add_user':
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $stmt->execute([$_POST['username'] ?? '', password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT)]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'update_user':
        try {
            $query = "UPDATE users SET username = ?" . (!empty($_POST['password']) ? ", password = ?" : "") . " WHERE id = ?";
            $params = [$_POST['username'] ?? ''];
            if (!empty($_POST['password'])) $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $params[] = $_POST['user_id'] ?? 0;
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'delete_user':
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND id != ?");
            $stmt->execute([$_POST['id'] ?? 0, $_SESSION['user_id']]);
            echo json_encode(['success' => $stmt->rowCount() > 0]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'change_password':
        try {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            if (password_verify($_POST['current_password'] ?? '', $user['password'])) {
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([password_hash($_POST['new_password'] ?? '', PASSWORD_DEFAULT), $_SESSION['user_id']]);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_settings':
        try {
            $stmt = $pdo->query("SELECT * FROM settings LIMIT 1");
            echo json_encode(['success' => true, 'data' => $stmt->fetch()]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'save_settings':
        try {
            $stmt = $pdo->prepare("UPDATE settings SET site_name = ?, site_location = ?, email_notifications = ?, sms_notifications = ?, fundi_daily_rate = ?, casual_daily_rate = ? WHERE id = 1");
            $stmt->execute([
                $_POST['site_name'] ?? '',
                $_POST['site_location'] ?? '',
                $_POST['email_notifications'] ?? 0,
                $_POST['sms_notifications'] ?? 0,
                $_POST['fundi_daily_rate'] ?? 1500.00,
                $_POST['casual_daily_rate'] ?? 1000.00
            ]);
            if ($stmt->rowCount() == 0) {
                $stmt = $pdo->prepare("INSERT INTO settings (site_name, site_location, email_notifications, sms_notifications, fundi_daily_rate, casual_daily_rate) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['site_name'] ?? '',
                    $_POST['site_location'] ?? '',
                    $_POST['email_notifications'] ?? 0,
                    $_POST['sms_notifications'] ?? 0,
                    $_POST['fundi_daily_rate'] ?? 1500.00,
                    $_POST['casual_daily_rate'] ?? 1000.00
                ]);
            }
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'get_charts':
        try {
            // Expenditure chart (weekly, only paid payments)
            $week_start = date('Y-m-d', strtotime('monday this week'));
            $week_end = date('Y-m-d', strtotime('sunday this week'));
            $stmt = $pdo->prepare("SELECT payment_description, SUM(total_amount) as total FROM payments WHERE payment_date >= ? AND payment_date <= ? AND payment_status = 'paid' GROUP BY payment_description");
            $stmt->execute([$week_start, $week_end]);
            $expenditure = $stmt->fetchAll();
            $expenditure_labels = array_column($expenditure, 'payment_description');
            $expenditure_data = array_column($expenditure, 'total');

            // Worker payments for expenditure chart
            $stmt = $pdo->query("SELECT fundi_daily_rate, casual_daily_rate FROM settings LIMIT 1");
            $settings = $stmt->fetch();
            $fundi_rate = $settings['fundi_daily_rate'] ?? 1500.00;
            $casual_rate = $settings['casual_daily_rate'] ?? 1000.00;

            $stmt = $pdo->prepare("SELECT p.worker_type, p.daily_payments FROM payments p WHERE p.worker_id IS NOT NULL AND p.payment_date >= ? AND p.payment_date <= ? AND p.payment_status = 'paid'");
            $stmt->execute([$week_start, $week_end]);
            $worker_payments = $stmt->fetchAll();
            $worker_expenditure = ['Fundi Payments' => 0, 'Casual Payments' => 0];
            foreach ($worker_payments as $payment) {
                $daily_payments = json_decode($payment['daily_payments'], true);
                $key = $payment['worker_type'] === 'fundi' ? 'Fundi Payments' : 'Casual Payments';
                foreach ($daily_payments as $amount) {
                    $worker_expenditure[$key] += floatval($amount);
                }
            }

            $expenditure_labels = array_merge($expenditure_labels, array_keys($worker_expenditure));
            $expenditure_data = array_merge($expenditure_data, array_values($worker_expenditure));

            // Progress chart
            $stmt = $pdo->query("SELECT progress_date, percentage FROM progress ORDER BY progress_date");
            $progress = $stmt->fetchAll();
            $progress_labels = array_column($progress, 'progress_date');
            $progress_data = array_column($progress, 'percentage');

            // Milestone chart
            $stmt = $pdo->query("SELECT milestone, AVG(percentage) as avg_percentage FROM progress GROUP BY milestone");
            $milestones = $stmt->fetchAll();
            $milestone_labels = array_column($milestones, 'milestone');
            $milestone_data = array_column($milestones, 'avg_percentage');

            echo json_encode([
                'success' => true,
                'expenditure' => ['labels' => $expenditure_labels, 'data' => $expenditure_data],
                'progress' => ['labels' => $progress_labels, 'data' => $progress_data],
                'milestones' => ['labels' => $milestone_labels, 'data' => $milestone_data]
            ]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>