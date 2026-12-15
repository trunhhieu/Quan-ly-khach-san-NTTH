<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Uses the complete, isolated booking lifecycle fixture. Never connects to the real CSDL.
ob_start();
require __DIR__ . '/staff-integration.php';
ob_end_clean();
require_once __DIR__ . '/../app/Legacy/Services/BookingReviewService.php';
$checks = 0;
$db->exec('CREATE TABLE booking_review_links (BookingId INTEGER PRIMARY KEY, ReviewId INTEGER NOT NULL UNIQUE)');
$service = new BookingReviewService($db);
$completed = $db->query('SELECT b.BookingStatus,b.PaymentStatus,o.* FROM bookings b JOIN staff_booking_operations o ON o.BookingId=b.Id WHERE b.Id=10')->fetch(PDO::FETCH_ASSOC);
check(BookingReviewService::eligible($completed), 'completed paid confirmed booking eligible');
foreach (['ConfirmedBy','ConfirmedAt','CheckedInBy','CheckedInAt','CheckedOutBy','CheckedOutAt','PaymentConfirmedBy','PaymentConfirmedAt'] as $field) {
    $incomplete = $completed; $incomplete[$field] = null;
    check(!BookingReviewService::eligible($incomplete), 'missing ' . $field . ' is ineligible');
}
foreach (['Pending','Cancelled'] as $status) {
    $incomplete = $completed; $incomplete['BookingStatus'] = $status;
    check(!BookingReviewService::eligible($incomplete), 'status must be confirmed');
}
$incomplete=$completed; $incomplete['PaymentStatus']='Unpaid';
check(!BookingReviewService::eligible($incomplete), 'unpaid ineligible');
check($service->read(1,10) === null, 'legacy room reviews not attached to an arbitrary booking');
reject(fn() => $service->read(2,10), 404, 'another customer cannot read review');
reject(fn() => $service->save(2,10,5,'Other user'), 404, 'another customer cannot create review');
reject(fn() => $service->delete(2,10), 404, 'another customer cannot delete review');
reject(fn() => $service->save(1,14,5,'Not checked out'), 403, 'checkin only cannot review');
foreach ([0,6,'x','2.5'] as $rating) reject(fn() => $service->save(1,10,$rating,'Valid text'), 422, 'invalid stars rejected');
reject(fn() => $service->save(1,10,5,''), 422, 'empty comment rejected');
reject(fn() => $service->save(1,10,5,str_repeat('a',2001)), 422, 'long comment rejected');
$oldCount=(int)value('SELECT COUNT(*) FROM reviews');
$review=$service->save(1,10,5,"Good stay\nHelpful staff.");
check($review['rating']===5 && $review['comment']==="Good stay\nHelpful staff.", 'review stored with selected stars and text');
check((int)value('SELECT COUNT(*) FROM reviews')===$oldCount+1, 'public reviews receive new review');
check(value('SELECT Username FROM reviews WHERE Id='.$review['id'])==='guest', 'username taken from owner account');
check(value('SELECT RoomNumber FROM reviews WHERE Id='.$review['id'])==='201', 'room taken from booking');
check($service->read(1,10)['id']===$review['id'], 'read back same review');
$edited=$service->save(1,10,3,'Updated experience');
check($edited['id']===$review['id'] && $edited['rating']===3, 'editing updates same review');
check((int)value('SELECT COUNT(*) FROM reviews')===$oldCount+1, 'second submission does not create duplicate');
check((int)value('SELECT COUNT(*) FROM booking_review_links WHERE BookingId=10')===1, 'one link per booking');
reject(fn() => $service->save(2,10,1,'Overwrite'), 404, 'cannot overwrite another review');
check($service->read(1,10)['comment']==='Updated experience', 'unauthorized edit has no effect');
$db->exec('CREATE TRIGGER reject_review_delete BEFORE DELETE ON reviews BEGIN SELECT RAISE(ABORT,\'simulate failure\'); END');
try { $service->delete(1,10); throw new RuntimeException('Expected rollback'); } catch (PDOException $error) {}
check($service->read(1,10)!==null, 'failed delete rolls back link deletion');
check(!$db->inTransaction(), 'failed delete transaction closed');
$db->exec('DROP TRIGGER reject_review_delete');
$service->delete(1,10);
check($service->read(1,10)===null, 'deletion returns booking to not reviewed');
check((int)value('SELECT COUNT(*) FROM reviews')===$oldCount, 'public review deleted');
check((int)value('SELECT COUNT(*) FROM booking_review_links')===0, 'review link deleted');
$service->delete(1,10);
check((int)value('SELECT COUNT(*) FROM reviews')===$oldCount, 'repeated delete safe');
$new=$service->save(1,10,4,'New review after deletion');
check($new['rating']===4, 'can review again after deleting');
$db->exec('DELETE FROM reviews WHERE Id='.$new['id']);
$recovered=$service->save(1,10,5,'Recover orphan link');
check($recovered['id']!==$new['id'], 'stale link repaired if public review removed externally');
echo "$checks booking review checks passed using an isolated SQLite database.\n";
