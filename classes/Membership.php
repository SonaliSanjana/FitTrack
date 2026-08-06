<?php
/**
 * FitTrack - Membership (Subscription) Model
 */

require_once __DIR__ . '/Model.php';
require_once __DIR__ . '/MembershipPlan.php';

class Membership extends Model {
    protected static string $table = 'memberships';

    /**
     * Create a new membership subscription for a member
     */
    public static function assignPlan(int $memberId, int $planId, string $startDate, float $discount = 0.00, float $paid = 0.00, string $notes = ''): int {
        $plan = MembershipPlan::find($planId);
        if (!$plan) {
            throw new Exception('Membership plan not found.');
        }

        $durationMonths = (int) $plan['duration_months'];
        $endDate = date('Y-m-d', strtotime("+{$durationMonths} months", strtotime($startDate)));

        $planPrice = (float) $plan['price'] + (float) $plan['registration_fee'];
        $totalAmount = max(0, $planPrice - $discount);
        $paidAmount = min($totalAmount, max(0, $paid));
        $balanceAmount = $totalAmount - $paidAmount;

        // Deactivate previous active memberships for this member
        Database::query("UPDATE memberships SET status = 'Renewed' WHERE member_id = :mid AND status = 'Active'", [':mid' => $memberId]);

        // Insert new membership
        $membershipId = self::create([
            'member_id' => $memberId,
            'plan_id' => $planId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'plan_price' => $planPrice,
            'discount_amount' => $discount,
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'balance_amount' => $balanceAmount,
            'status' => 'Active',
            'notes' => $notes,
        ]);

        // Update member status to Active
        Database::query("UPDATE members SET status = 'Active' WHERE id = :mid", [':mid' => $memberId]);

        return $membershipId;
    }

    /**
     * Renew a member's subscription
     */
    public static function renew(int $memberId, int $planId, float $discount = 0.00, float $paid = 0.00, string $notes = ''): int {
        // Find latest membership
        $latest = Database::fetchOne("SELECT * FROM memberships WHERE member_id = :mid ORDER BY end_date DESC LIMIT 1", [':mid' => $memberId]);

        $today = date('Y-m-d');
        if ($latest && $latest['end_date'] > $today) {
            $startDate = date('Y-m-d', strtotime('+1 day', strtotime($latest['end_date'])));
        } else {
            $startDate = $today;
        }

        return self::assignPlan($memberId, $planId, $startDate, $discount, $paid, $notes);
    }

    /**
     * Auto-check and update expired memberships
     */
    public static function updateExpiredStatuses(): int {
        $today = date('Y-m-d');
        $sql = "UPDATE memberships SET status = 'Expired' WHERE end_date < :today AND status = 'Active'";
        $stmt = Database::query($sql, [':today' => $today]);
        $count = $stmt->rowCount();

        // Also update member status to Expired if no active memberships remain
        Database::query("UPDATE members m SET status = 'Expired' 
                         WHERE m.status = 'Active' 
                         AND NOT EXISTS (SELECT 1 FROM memberships ms WHERE ms.member_id = m.id AND ms.status = 'Active')");

        return $count;
    }

    /**
     * Get expiring memberships within N days (e.g. 7 days)
     */
    public static function getExpiringMemberships(int $days = 7): array {
        $today = date('Y-m-d');
        $targetDate = date('Y-m-d', strtotime("+{$days} days"));

        $sql = "SELECT ms.*, m.first_name, m.last_name, m.member_code, m.phone, m.email, p.plan_name,
                       DATEDIFF(ms.end_date, :today) AS days_left
                FROM memberships ms
                JOIN members m ON ms.member_id = m.id
                JOIN membership_plans p ON ms.plan_id = p.id
                WHERE ms.status = 'Active' AND ms.end_date BETWEEN :today AND :targetDate
                ORDER BY ms.end_date ASC";

        return Database::fetchAll($sql, [':today' => $today, ':targetDate' => $targetDate]);
    }
}
