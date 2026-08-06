<?php
/**
 * FitTrack - Payment Model & Invoicing Engine
 */

require_once __DIR__ . '/Model.php';

class Payment extends Model {
    protected static string $table = 'payments';

    /**
     * Generate unique sequential invoice number (e.g. INV-202608-0001)
     */
    public static function generateInvoiceNo(): string {
        $prefix = 'INV-' . date('Ym') . '-';
        $sql = "SELECT invoice_no FROM payments WHERE invoice_no LIKE :prefix ORDER BY id DESC LIMIT 1";
        $last = Database::fetchColumn($sql, [':prefix' => $prefix . '%']);

        if ($last) {
            $num = (int) substr($last, strlen($prefix)) + 1;
        } else {
            $num = 1;
        }

        return $prefix . str_pad((string)$num, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Process and record a payment with transaction safety
     */
    public static function recordPayment(int $membershipId, int $memberId, float $amount, string $method = 'Cash', ?string $reference = null, ?string $notes = null, ?int $userId = null): array {
        if ($amount <= 0) {
            throw new Exception('Payment amount must be greater than zero.');
        }

        Database::beginTransaction();

        try {
            // 1. Fetch current membership details
            $membership = Database::fetchOne("SELECT * FROM memberships WHERE id = :id FOR UPDATE", [':id' => $membershipId]);
            if (!$membership) {
                throw new Exception('Membership record not found.');
            }

            // 2. Generate invoice number
            $invoiceNo = self::generateInvoiceNo();
            $paymentDate = date('Y-m-d');

            // 3. Insert payment record
            $paymentId = self::create([
                'invoice_no' => $invoiceNo,
                'membership_id' => $membershipId,
                'member_id' => $memberId,
                'amount' => $amount,
                'payment_method' => $method,
                'transaction_reference' => $reference,
                'payment_date' => $paymentDate,
                'received_by_user_id' => $userId,
                'notes' => $notes,
            ]);

            // 4. Update membership paid & balance amounts
            $newPaid = (float) $membership['paid_amount'] + $amount;
            $newBalance = max(0, (float) $membership['total_amount'] - $newPaid);

            Database::query("UPDATE memberships SET paid_amount = :paid, balance_amount = :balance WHERE id = :id", [
                ':paid' => $newPaid,
                ':balance' => $newBalance,
                ':id' => $membershipId,
            ]);

            Database::commit();

            return [
                'payment_id' => $paymentId,
                'invoice_no' => $invoiceNo,
                'amount' => $amount,
                'new_balance' => $newBalance,
            ];
        } catch (Exception $e) {
            Database::rollBack();
            throw $e;
        }
    }

    /**
     * Get full invoice details for printable view
     */
    public static function getInvoice(string $invoiceNo): ?array {
        $sql = "SELECT p.*, 
                       m.first_name, m.last_name, m.member_code, m.email, m.phone, m.address, m.nic_passport,
                       ms.start_date, ms.end_date, ms.plan_price, ms.discount_amount, ms.total_amount, ms.paid_amount AS total_paid, ms.balance_amount,
                       pl.plan_name, pl.duration_months,
                       u.full_name AS received_by_name
                FROM payments p
                JOIN members m ON p.member_id = m.id
                JOIN memberships ms ON p.membership_id = ms.id
                JOIN membership_plans pl ON ms.plan_id = pl.id
                LEFT JOIN users u ON p.received_by_user_id = u.id
                WHERE p.invoice_no = :inv LIMIT 1";

        return Database::fetchOne($sql, [':inv' => $invoiceNo]);
    }

    /**
     * Get payment ledger with search and filters
     */
    public static function getLedger(string $search = '', string $startDate = '', string $endDate = '', int $limit = 20, int $offset = 0): array {
        $sql = "SELECT p.*, 
                       m.first_name, m.last_name, m.member_code,
                       pl.plan_name,
                       u.full_name AS received_by_name
                FROM payments p
                JOIN members m ON p.member_id = m.id
                JOIN memberships ms ON p.membership_id = ms.id
                JOIN membership_plans pl ON ms.plan_id = pl.id
                LEFT JOIN users u ON p.received_by_user_id = u.id
                WHERE 1=1";

        $params = [];

        if (!empty($search)) {
            $sql .= " AND (p.invoice_no LIKE :s1 OR m.first_name LIKE :s2 OR m.last_name LIKE :s3 OR m.member_code LIKE :s4)";
            $searchWild = '%' . $search . '%';
            $params[':s1'] = $searchWild;
            $params[':s2'] = $searchWild;
            $params[':s3'] = $searchWild;
            $params[':s4'] = $searchWild;
        }

        if (!empty($startDate)) {
            $sql .= " AND p.payment_date >= :sdate";
            $params[':sdate'] = $startDate;
        }

        if (!empty($endDate)) {
            $sql .= " AND p.payment_date <= :edate";
            $params[':edate'] = $endDate;
        }

        $sql .= " ORDER BY p.id DESC LIMIT {$limit} OFFSET {$offset}";

        return Database::fetchAll($sql, $params);
    }

    /**
     * Get revenue stats
     */
    public static function getRevenueStats(): array {
        $today = date('Y-m-d');
        $thisMonthStart = date('Y-m-01');
        $lastMonthStart = date('Y-m-01', strtotime('-1 month'));
        $lastMonthEnd = date('Y-m-t', strtotime('-1 month'));

        $todayRev = (float) Database::fetchColumn("SELECT SUM(amount) FROM payments WHERE payment_date = :t", [':t' => $today]) ?: 0.00;
        $thisMonthRev = (float) Database::fetchColumn("SELECT SUM(amount) FROM payments WHERE payment_date >= :m", [':m' => $thisMonthStart]) ?: 0.00;
        $lastMonthRev = (float) Database::fetchColumn("SELECT SUM(amount) FROM payments WHERE payment_date BETWEEN :s AND :e", [':s' => $lastMonthStart, ':e' => $lastMonthEnd]) ?: 0.00;
        $totalRev = (float) Database::fetchColumn("SELECT SUM(amount) FROM payments") ?: 0.00;

        return [
            'today' => $todayRev,
            'this_month' => $thisMonthRev,
            'last_month' => $lastMonthRev,
            'total' => $totalRev,
        ];
    }
}
