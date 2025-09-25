<?php
// Scheduled cleanup script for BookSwap
// Deletes accepted contact requests and related messages older than 3 months
require_once 'includes/db.php';

$db = get_database_connection();

// Calculate the cutoff date (3 months ago)
$cutoff = (new DateTime('-3 months'))->format('Y-m-d H:i:s');

// 1. Find all accepted requests older than 3 months
$old_requests_stmt = $db->prepare('SELECT id, requester_id, book_owner_id, book_id FROM contact_requests WHERE status = "accepted" AND timestamp < ?');
$old_requests_stmt->execute([$cutoff]);
$old_requests = $old_requests_stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Delete related messages (if using exchange_messages table)
foreach ($old_requests as $req) {
    $del_msg_stmt = $db->prepare('DELETE FROM exchange_messages WHERE book_id = ? AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))');
    $del_msg_stmt->execute([$req['book_id'], $req['requester_id'], $req['book_owner_id'], $req['book_owner_id'], $req['requester_id']]);
}

// 3. Delete the old requests
$del_req_stmt = $db->prepare('DELETE FROM contact_requests WHERE status = "accepted" AND timestamp < ?');
$del_req_stmt->execute([$cutoff]);

// 4. Optionally, delete rejected requests older than 3 months as well
$del_rej_stmt = $db->prepare('DELETE FROM contact_requests WHERE status = "rejected" AND timestamp < ?');
$del_rej_stmt->execute([$cutoff]);

// 5. Output summary
echo "Cleanup complete. Deleted " . count($old_requests) . " accepted requests and related messages older than 3 months.\n"; 