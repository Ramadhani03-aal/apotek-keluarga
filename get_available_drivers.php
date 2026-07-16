<?php
include "db.php";

$q = mysqli_query($conn,"
    SELECT id, name
    FROM users
    WHERE role='driver'
    ORDER BY name ASC
");

while($driver = mysqli_fetch_assoc($q)){

    $driver_id = $driver['id'];

    $active = mysqli_fetch_assoc(
        mysqli_query($conn,"
            SELECT COUNT(*) total
            FROM sales
            WHERE driver_id='$driver_id'
            AND status IN ('process','delivery')
        ")
    );

    $total = $active['total'] ?? 0;
?>

<div class="driver-card">

    <div class="driver-info">
        <h3>
            👤 <?= htmlspecialchars($driver['name']) ?>
        </h3>

        <p>
            🚚 Active Deliveries:
            <strong><?= $total ?></strong>
        </p>
    </div>

    <button
        class="assign-btn"
        onclick="assignDriver(
            <?= $driver_id ?>,
            '<?= htmlspecialchars($driver['name']) ?>'
        )">
        Assign
    </button>

</div>

<?php } ?>