<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Run: php -d extension=pdo_sqlite tests/staff-integration.php
// This uses an isolated in-memory database, never the application's database.
require_once __DIR__ . '/../app/Legacy/Services/StaffHotelService.php';
require_once __DIR__ . '/../app/Legacy/Services/BookingCancellation.php';

class StaffTestDatabase extends PDO
{
    public function __construct()
    {
        parent::__construct('sqlite::memory:');
        $this->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->sqliteCreateFunction('NOW', static fn() => (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s'));
    }
    private function translate(string $sql): string
    {
        $sql = str_replace([' FOR UPDATE', 'INSERT IGNORE', 'DATE_SUB(NOW(), INTERVAL 1 HOUR)', 'UNIX_TIMESTAMP(DATE_ADD(b.BookedAt, INTERVAL 1 HOUR))'],
            ['', 'INSERT OR IGNORE', "datetime(NOW(), '-1 hour')", "strftime('%s', b.BookedAt, '+1 hour')"], $sql);
        if (str_contains($sql, 'ON DUPLICATE KEY UPDATE Price')) {
            return str_replace('ON DUPLICATE KEY UPDATE Price = VALUES(Price)', 'ON CONFLICT(Address, ServiceId) DO UPDATE SET Price = excluded.Price', $sql);
        }
        if (str_contains($sql, 'ON DUPLICATE KEY')) {
            $sql = preg_replace('/ON DUPLICATE KEY UPDATE .*/s', 'ON CONFLICT(RoomId) DO UPDATE SET CleaningRequired = excluded.CleaningRequired, UpdatedBy = excluded.UpdatedBy, UpdatedAt = NOW()', $sql);
        }
        return $sql;
    }
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare($this->translate($query), $options);
    }
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        return $fetchMode === null ? parent::query($this->translate($query)) : parent::query($this->translate($query), $fetchMode, ...$fetchModeArgs);
    }
}

$db = new StaffTestDatabase();
$tables = [
    'employees' => 'Id INTEGER PRIMARY KEY, Username TEXT, FullName TEXT, Position TEXT, Status TEXT, WorkAddress TEXT',
    'users' => 'Id INTEGER PRIMARY KEY, Username TEXT, DisplayName TEXT, Email TEXT, EmailVerified INTEGER',
    'rooms' => 'Id INTEGER PRIMARY KEY, RoomNumber TEXT, RoomType TEXT, HasBalcony INTEGER, Status TEXT, Address TEXT, CompletedBookingCount INTEGER DEFAULT 0, RoomTier TEXT',
    'roomprices' => 'Address TEXT, RoomTier TEXT, PricePerNight NUMERIC, DiscountPercent NUMERIC, UNIQUE (Address, RoomTier)',
    'roomimages' => 'Id INTEGER PRIMARY KEY, Address TEXT, RoomTier TEXT, ImagePath TEXT, IsPrimary INTEGER, SortOrder INTEGER',
    'bookings' => 'Id INTEGER PRIMARY KEY AUTOINCREMENT, UserId INTEGER, RoomId INTEGER, ContactEmail TEXT, ContactPhone TEXT, CheckInDate TEXT, CheckOutDate TEXT, BookingStatus TEXT, PaymentStatus TEXT, TotalAmount NUMERIC, BookedAt TEXT',
    'bookingservices' => 'BookingId INTEGER, ServiceId INTEGER, ServiceName TEXT, PricePerPersonPerNight NUMERIC, GuestCount INTEGER',
    'services' => 'Id INTEGER PRIMARY KEY, ServiceName TEXT, Price NUMERIC',
    'serviceprices' => 'Address TEXT, ServiceId INTEGER, Price NUMERIC, PRIMARY KEY (Address, ServiceId)',
    'reviews' => 'Id INTEGER PRIMARY KEY AUTOINCREMENT, RoomNumber TEXT, Address TEXT, Username TEXT, Rating INTEGER, Comment TEXT, CreatedAt TEXT',
    'staff_booking_operations' => 'BookingId INTEGER PRIMARY KEY, GuestName TEXT, CreatedBy INTEGER, ConfirmedBy INTEGER, ConfirmedAt TEXT, CheckedInBy INTEGER, CheckedInAt TEXT, PaymentConfirmedBy INTEGER, PaymentConfirmedAt TEXT, CheckedOutBy INTEGER, CheckedOutAt TEXT, CountedAt TEXT, CancelledBy INTEGER, CancelledAt TEXT',
    'staff_room_operations' => 'RoomId INTEGER PRIMARY KEY, CleaningRequired INTEGER DEFAULT 0, UpdatedBy INTEGER, UpdatedAt TEXT',
];
foreach ($tables as $name => $definition) $db->exec("CREATE TABLE $name ($definition)");
// DDL is represented by the test schema above; application queries and transactions run unchanged.
$schemaReady = new ReflectionProperty(BookingOperations::class, 'ready');
$schemaReady->setValue(null, [spl_object_id($db) => true]);
$db->exec("INSERT INTO employees VALUES (1,'staffA','Staff A','Reception','Active','Address A'), (2,'staffB','Staff B','Reception','Active','Address B'), (3,'disabled','Disabled','Reception','Inactive','Address A'), (4,'unassigned','No address','Reception','Active','')");
$db->exec("INSERT INTO users VALUES (1,'guest','Guest Display','guest@example.test',1), (2,'unverified','Unverified','unverified@example.test',0)");
$db->exec("INSERT INTO rooms VALUES (1,'201','Small',1,'Available','Address A',0,'Standard'),(2,'301','Small',0,'Available','Address B',0,'Standard'),(3,'202','Large',1,'Available','Address A',0,'Standard'),(4,'203','Small',0,'Maintenance','Address A',0,'Deluxe'),(5,'204','Small',0,'Available','Address A',0,'Unpriced'),(6,'205','Small',1,'Available','Address A',0,'Suite')");
$db->exec("INSERT INTO roomprices VALUES ('Address A','Standard',500000,10),('Address B','Standard',600000,0),('Address A','Deluxe',700000,0),('Address A','Suite',800000,0)");
$db->exec("INSERT INTO roomimages VALUES (1,'Address B','Standard','assets/images/foreign.jpg',1,1),(2,'Address A','Standard','assets/images/standard.jpg',1,2),(3,'Address A','Standard','assets/images/gallery.jpg',0,1)");
$db->exec("INSERT INTO services VALUES (1,'Breakfast',50000)");
$db->exec("INSERT INTO reviews (RoomNumber,Address,Username,Rating,Comment,CreatedAt) VALUES ('201','Address A','guest',5,'Good room',NOW()),('301','Address B','other',4,'Other site',NOW()),('201','Address B','other',4,'Wrong address',NOW())");
$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
$today = $now->format('Y-m-d');
$tomorrow = $now->modify('+1 day')->format('Y-m-d');
$dayAfter = $now->modify('+2 days')->format('Y-m-d');
$insert = $db->prepare("INSERT INTO bookings (Id,UserId,RoomId,ContactEmail,ContactPhone,CheckInDate,CheckOutDate,BookingStatus,PaymentStatus,TotalAmount,BookedAt) VALUES (?,1,?,'guest@example.test','0900000001',?,?,?,'Unpaid',1000000,?)");
foreach ([[10,1,$today,$dayAfter,'Pending',-10],[11,3,$tomorrow,$dayAfter,'Pending',-61],[12,2,$today,$dayAfter,'Confirmed',-10],[14,6,$today,$tomorrow,'Confirmed',-10]] as [$id,$room,$in,$out,$status,$minutes]) {
    $insert->execute([$id,$room,$in,$out,$status,$now->modify("$minutes minutes")->format('Y-m-d H:i:s')]);
}
$db->exec("INSERT INTO bookingservices VALUES (10,1,'Breakfast',50000,1)");
$service = new StaffHotelService($db, 1);
$checks = 0;
function check(bool $condition, string $name): void
{
    global $checks;
    if (!$condition) throw new RuntimeException('FAILED: ' . $name);
    $checks++;
}
function reject(callable $callback, int $code, string $name): void
{
    try { $callback(); } catch (DomainException $error) { check($error->getCode() === $code, $name); return; }
    throw new RuntimeException('FAILED, expected rejection: ' . $name);
}
function value(string $sql): mixed { global $db; return $db->query($sql)->fetchColumn(); }

$data = $service->data();
check(count($data['rooms']) === 6, 'all branch rooms loaded in unified staff view');
check(count($data['bookings']) === 4, 'all branch bookings loaded in unified staff view');
check(count($data['reviews']) === 3, 'all branch reviews loaded in unified staff view');
check($data['bookings'][0]['name'] === 'Guest Display', 'real display name loaded');
check($data['rooms'][0]['price'] === 450000.0, 'discounted room price');
check($data['rooms'][0]['tier'] === 'Standard' && $data['rooms'][0]['basePrice'] === 500000.0
    && $data['rooms'][0]['discountPercent'] === 10.0, 'staff room tier and pricing details');
check($data['rooms'][0]['image'] === 'assets/images/standard.jpg' && $data['rooms'][1]['image'] === $data['rooms'][0]['image'],
    'rooms share their primary image by address and tier');
check(count(array_values(array_filter($data['bookings'], fn($b) => $b['id'] === 10))[0]['services']) === 1, 'booked services loaded');
reject(fn() => (new StaffHotelService($db, 4))->data(), 422, 'empty address cannot see all facilities');
reject(fn() => (new StaffHotelService($db, 3))->mutate('activate', 4), 401, 'inactive employee rejected');
reject(fn() => $service->mutate('cancel', 9999), 404, 'missing booking rejected');
reject(fn() => $service->mutate('activate', 9999), 404, 'missing room rejected');
reject(fn() => $service->mutate('confirm', 11), 409, 'expired pending cannot be confirmed');
reject(fn() => $service->mutate('pay', 10), 409, 'pending cannot be marked paid');
$service->mutate('confirm', 10);
check(value('SELECT BookingStatus FROM bookings WHERE Id=10') === 'Confirmed', 'confirm persists');
check((int) value('SELECT ConfirmedBy FROM staff_booking_operations WHERE BookingId=10') === 1, 'confirm actor recorded');
reject(fn() => $service->mutate('confirm', 10), 409, 'repeated confirmation rejected');
reject(fn() => $service->mutate('checkout', 10), 409, 'cannot checkout before checkin and payment');
$service->mutate('checkin', 10);
check((bool) value('SELECT CheckedInAt FROM staff_booking_operations WHERE BookingId=10'), 'checkin persists');
reject(fn() => $service->mutate('checkin', 10), 409, 'repeated checkin rejected');
reject(fn() => BookingCancellation::cancel($db, 1, 10), 0, 'customer cannot cancel after checkin');
reject(fn() => $service->mutate('cancel', 10), 409, 'staff cannot cancel checked-in booking');
reject(fn() => $service->mutate('checkout', 10), 409, 'unpaid checkout rejected');
$db->exec("UPDATE bookings SET ContactEmail = 'booking-contact@example.test' WHERE Id = 10");
$paymentEmails = [];
$recordPaymentEmail = static function (string $email, int $bookingId, string $roomNumber, float $amount) use (&$paymentEmails, $db): void {
    check(!$db->inTransaction(), 'payment notification starts after commit');
    $paymentEmails[] = [$email, $bookingId, $roomNumber, $amount];
};
$service->mutate('pay', 10, [], $recordPaymentEmail);
check(value('SELECT PaymentStatus FROM bookings WHERE Id=10') === 'Paid', 'paid status persisted');
check((int) value('SELECT PaymentConfirmedBy FROM staff_booking_operations WHERE BookingId=10') === 1, 'payment actor recorded');
reject(fn() => $service->mutate('pay', 10, [], $recordPaymentEmail), 409, 'repeated payment rejected');
check($paymentEmails === [['booking-contact@example.test', 10, '201', 1000000.0]], 'notification uses booking contact and amount exactly once');
$service->mutate('checkout', 10);
check((int) value('SELECT CompletedBookingCount FROM rooms WHERE Id=1') === 1, 'completed count increments once');
check((int) value('SELECT CleaningRequired FROM staff_room_operations WHERE RoomId=1') === 1, 'checkout requires cleaning');
reject(fn() => $service->mutate('checkout', 10), 409, 'repeated checkout rejected');
check((int) value('SELECT CompletedBookingCount FROM rooms WHERE Id=1') === 1, 'count cannot increment twice');
check(!BookingAvailability::hasConflict($db, 1, $tomorrow, $dayAfter), 'completed booking releases room dates');
$service->mutate('clean', 1);
check((int) value('SELECT CleaningRequired FROM staff_room_operations WHERE RoomId=1') === 0, 'cleaning completion persists');
$service->mutate('activate', 4);
check(value('SELECT Status FROM rooms WHERE Id=4') === 'Available', 'room activation persists');
$start = BookingAvailability::earliestCheckIn();
$end = (new DateTimeImmutable($start))->modify('+2 days')->format('Y-m-d');
$input = ['room_id'=>3,'name'=>'Counter Guest','email'=>'guest@example.test','phone'=>'0900000001','in'=>$start,'out'=>$end,'total'=>1];
$id = $service->mutate('create', 0, $input);
check((float) value("SELECT TotalAmount FROM bookings WHERE Id=$id") === 900000.0, 'counter total calculated from database');
check((int) value("SELECT COUNT(*) FROM bookingservices WHERE BookingId=$id") === 0, 'counter booking without services has no service rows');
check(value("SELECT GuestName FROM staff_booking_operations WHERE BookingId=$id") === 'Counter Guest', 'counter guest name persisted');
reject(fn() => $service->mutate('create', 0, $input), 409, 'overlapping counter booking rejected');
$input['room_id']=4; $input['email']='unverified@example.test';
$db->exec("INSERT INTO services VALUES (2,'Dinner',75000)");
$input['service_ids'] = [1, '2', '1'];
$input['service_guests'] = 3;
reject(fn() => $service->mutate('create', 0, $input), 422, 'service guests cannot exceed room capacity');
$input['service_guests'] = 2;
reject(fn() => $service->mutate('create', 0, array_replace($input, ['service_ids' => [999]])), 422, 'unknown service rejected');
$db->exec("CREATE TRIGGER reject_counter_service BEFORE INSERT ON bookingservices WHEN NEW.ServiceId=2 BEGIN SELECT RAISE(ABORT,'simulate service write failure'); END");
try {
    $service->mutate('create', 0, $input);
    throw new RuntimeException('Expected database failure while saving counter services');
} catch (PDOException $error) {
}
check((int) value('SELECT COUNT(*) FROM bookings WHERE RoomId=4') === 0, 'failed service write rolls back the counter booking');
check((int) value('SELECT COUNT(*) FROM bookingservices WHERE BookingId NOT IN (SELECT Id FROM bookings)') === 0, 'failed service write leaves no orphaned rows');
$db->exec('DROP TRIGGER reject_counter_service');
$serviceBookingId = $service->mutate('create', 0, $input);
check(value("SELECT ContactEmail FROM bookings WHERE Id=$serviceBookingId") === 'unverified@example.test', 'counter email is stored without verification');
check((float) value("SELECT TotalAmount FROM bookings WHERE Id=$serviceBookingId") === 1900000.0, 'counter total includes both services for two guests and two nights');
check((int) value("SELECT COUNT(*) FROM bookingservices WHERE BookingId=$serviceBookingId AND GuestCount=2") === 2, 'selected services saved once with the guest count');
$db->exec("INSERT INTO serviceprices VALUES ('Address A',1,50000),('Address B',1,55000)");
$service->mutate('service-price', 1, ['price'=>60000, 'address'=>'Address B']);
check((float) value("SELECT Price FROM serviceprices WHERE Address='Address A' AND ServiceId=1") === 60000.0, 'price saved to employee address');
check((float) value("SELECT Price FROM serviceprices WHERE Address='Address B' AND ServiceId=1") === 55000.0, 'another address is unchanged');
check((float) value('SELECT Price FROM services WHERE Id=1') === 50000.0, 'default service price unchanged');
check($service->data()['services'][0]['price'] === 60000.0
    && (new StaffHotelService($db, 2))->data()['services'][0]['price'] === 55000.0, 'staff reads its local price');
check((float) value('SELECT PricePerPersonPerNight FROM bookingservices WHERE BookingId=10') === 50000.0, 'booked service snapshot unchanged');
check((float) value("SELECT PricePerPersonPerNight FROM bookingservices WHERE BookingId=$serviceBookingId AND ServiceId=1") === 50000.0, 'counter booking keeps the original service price');
reject(fn() => $service->mutate('service-price', 1, ['price'=>-1]), 422, 'negative price rejected');
$service->mutate('checkin', 14);
$service->mutate('pay', 14);
$db->exec("CREATE TRIGGER reject_counter BEFORE UPDATE ON rooms WHEN OLD.Id=6 BEGIN SELECT RAISE(ABORT,'simulate failure'); END");
try { $service->mutate('checkout', 14); throw new RuntimeException('Expected database failure'); } catch (PDOException $error) {}
check(!value('SELECT CheckedOutAt FROM staff_booking_operations WHERE BookingId=14'), 'failed checkout rolls back timestamp');
check((int) value('SELECT CompletedBookingCount FROM rooms WHERE Id=6') === 0, 'failed checkout rolls back counter');
check(!$db->inTransaction(), 'failed transaction is closed');
$expired = BookingAvailability::expirePending($db);
check($expired === 1 && !value('SELECT Id FROM bookings WHERE Id=11'), 'expired pending deleted');
check((bool) value('SELECT Id FROM bookings WHERE Id=10'), 'completed history retained');
$live = $service->data();
check(count(array_filter($live['bookings'], fn($b) => $b['status']==='Completed')) === 1, 'completed status derived from persisted operations');
check(count(array_filter($live['rooms'], fn($r) => $r['status']==='occupied')) === 1, 'room occupancy from database');
if (in_array('--export', $argv, true)) echo json_encode($live, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
else echo "$checks integration checks passed using an isolated SQLite database.\n";
