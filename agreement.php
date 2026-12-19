<?php
// agreement.php (Root folder)
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = strtoupper(trim($user['role'] ?? ''));
$userId = (int)$user['id'];

$exId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($exId <= 0) {
    die("Invalid agreement ID.");
}

// এক্সিবিশন ও অর্গানাইজারের তথ্য আনা
$stmt = $pdo->prepare("
    SELECT e.*, 
           u.name AS organizer_name, 
           u.email AS organizer_email, 
           u.organization_name
    FROM exhibitions e
    INNER JOIN users u ON e.organizer_id = u.id
    WHERE e.id = ?
");
$stmt->execute([$exId]);
$ex = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ex) {
    die("Exhibition agreement not found.");
}

// নিরাপত্তা চেক: শুধু Super Admin/Admin অথবা সংশ্লিষ্ট Organizer দেখতে পারবে
$isAdmin = in_array($role, ['SUPER_ADMIN', 'ADMIN']);
$isOwner = ($role === 'ORGANIZER' && (int)$ex['organizer_id'] === $userId);

if (!$isAdmin && !$isOwner) {
    die("Access denied. You do not have permission to view this agreement.");
}

// শুধু APPROVED হলেই Agreement দেখাবে
if (($ex['approval_status'] ?? 'PENDING') !== 'APPROVED') {
    die("This exhibition hall request has not been approved yet.");
}

// কোন কপি দেখাচ্ছে তা নির্ধারণ (URL ?copy=admin বা রোল অনুযায়ী অটো)
$copyType = ($isAdmin && ($_GET['copy'] ?? 'admin') === 'admin') ? 'ADMIN' : 'ORGANIZER';
if ($isOwner) {
    $copyType = 'ORGANIZER';
}

$agreementNo = 'EF-AGR-' . date('Y') . '-' . str_pad((string)$ex['id'], 4, '0', STR_PAD_LEFT);
$approvedDate = !empty($ex['updated_at']) ? date('d M Y, h:i A', strtotime($ex['updated_at'])) : date('d M Y');
$hallNames = [
    'hall1' => 'Hall 01 — Grand Classical Museum (52 Slots)',
    'hall2' => 'Hall 02 — Noir Contemporary Darkroom (30 Slots)',
    'hall3' => 'Hall 03 — Celestial Botanical Pavilion (100 Slots)',
];
$hallLabel = $hallNames[$ex['hall_type'] ?? 'hall1'] ?? strtoupper($ex['hall_type']);
$orgDisplay = $ex['organization_name'] ?: $ex['organizer_name'];
$backUrl = $isAdmin ? 'admin/index.php' : 'organizer/index.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agreement <?= $agreementNo ?> (<?= $copyType ?> COPY) — ExhibitionFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #e9efed;
            color: #1a2423;
        }
        .font-serif-title { font-family: 'Cormorant Garamond', serif; }

        .a4-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 24px auto;
            background: #ffffff;
            padding: 18mm 20mm;
            box-shadow: 0 20px 50px rgba(26, 36, 35, 0.18);
            border-top: 6px solid #2c6461;
            position: relative;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-32deg);
            font-size: 64px;
            font-weight: 800;
            letter-spacing: 0.18em;
            color: rgba(44, 100, 97, 0.05);
            pointer-events: none;
            white-space: nowrap;
            user-select: none;
        }

        @media print {
            body { background: #fff !important; margin: 0; padding: 0; }
            .no-print { display: none !important; }
            .a4-sheet {
                margin: 0;
                box-shadow: none;
                width: 100%;
                min-height: auto;
                padding: 12mm 14mm;
            }
            @page {
                size: A4;
                margin: 0;
            }
        }
    </style>
</head>
<body>

    <!-- উপরের কন্ট্রোল বার (প্রিন্টে দেখাবে না) -->
    <div class="no-print max-w-[210mm] mx-auto mt-6 px-4 flex flex-wrap items-center justify-between gap-3">
        <a href="<?= $backUrl ?>" class="bg-white border border-[#c3d1cd] text-[#1a2423] text-xs font-semibold px-4 py-2 rounded-full hover:bg-[#f3f6f5] transition">
            ← Back to Dashboard
        </a>

        <div class="flex items-center gap-2">
            <?php if ($isAdmin): ?>
                <a href="agreement.php?id=<?= $exId ?>&copy=admin"
                   class="text-xs font-bold px-4 py-2 rounded-full border transition <?= $copyType === 'ADMIN' ? 'bg-[#1a2423] text-white border-[#1a2423]' : 'bg-white text-[#1a2423] border-[#c3d1cd]' ?>">
                    Admin Copy
                </a>
                <a href="agreement.php?id=<?= $exId ?>&copy=organizer"
                   class="text-xs font-bold px-4 py-2 rounded-full border transition <?= $copyType === 'ORGANIZER' ? 'bg-[#2c6461] text-white border-[#2c6461]' : 'bg-white text-[#1a2423] border-[#c3d1cd]' ?>">
                    Organizer Copy
                </a>
            <?php endif; ?>

            <button onclick="window.print()"
                    class="bg-[#9e763e] hover:bg-[#825e2e] text-white text-xs font-bold px-5 py-2 rounded-full shadow-md transition">
                🖨 Print / Save as PDF
            </button>
        </div>
    </div>

    <!-- আসল A4 Agreement পেজ -->
    <div class="a4-sheet">
        <div class="watermark"><?= $copyType ?> COPY</div>

        <!-- হেডার -->
        <div class="flex items-start justify-between border-b-2 border-[#e1eae8] pb-6 mb-8 relative z-10">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-[#2c6461]"></span>
                    <span class="font-serif-title text-3xl font-bold tracking-wide text-[#1a2423]">ExhibitionFlow</span>
                </div>
                <p class="text-[11px] uppercase tracking-[0.22em] text-[#556966] mt-1">3D Virtual Exhibition Hall Booking Agreement</p>
            </div>
            <div class="text-right">
                <span class="inline-block text-[10px] font-bold uppercase tracking-[0.2em] px-3 py-1 rounded-full border <?= $copyType === 'ADMIN' ? 'bg-[#1a2423] text-white border-[#1a2423]' : 'bg-[#e8f1f0] text-[#2c6461] border-[#2c6461]' ?>">
                    <?= $copyType ?> COPY
                </span>
                <p class="font-mono text-xs font-bold text-[#1a2423] mt-2"><?= $agreementNo ?></p>
                <p class="text-[11px] text-[#556966]">Issued: <?= $approvedDate ?></p>
            </div>
        </div>

        <!-- শিরোনাম -->
        <div class="text-center mb-8 relative z-10">
            <h1 class="font-serif-title text-3xl font-bold text-[#1a2423]">Official Hall Allocation & Hosting Agreement</h1>
            <p class="text-xs text-[#556966] mt-1">This agreement confirms the approval and allocation of a 3D museum wing on the ExhibitionFlow platform.</p>
        </div>

        <!-- পক্ষসমূহের তথ্য -->
        <div class="grid grid-cols-2 gap-6 mb-8 relative z-10">
            <div class="bg-[#f6f9f8] border border-[#dce5e3] rounded-xl p-4">
                <p class="text-[10px] uppercase tracking-[0.18em] text-[#2c6461] font-bold mb-2">Platform Authority (First Party)</p>
                <p class="font-bold text-sm text-[#1a2423]">ExhibitionFlow Super Admin</p>
                <p class="text-xs text-[#556966] mt-0.5">ExhibitionFlow 3D Pavilion Management</p>
                <p class="text-xs text-[#556966]">Status: <span class="text-[#2c6461] font-bold">APPROVED</span></p>
            </div>

            <div class="bg-[#f6f9f8] border border-[#dce5e3] rounded-xl p-4">
                <p class="text-[10px] uppercase tracking-[0.18em] text-[#9e763e] font-bold mb-2">Club / Organizer (Second Party)</p>
                <p class="font-bold text-sm text-[#1a2423]"><?= htmlspecialchars($orgDisplay) ?></p>
                <p class="text-xs text-[#556966] mt-0.5">Contact Person: <?= htmlspecialchars($ex['organizer_name']) ?></p>
                <p class="text-xs text-[#556966]">Email: <?= htmlspecialchars($ex['organizer_email']) ?></p>
            </div>
        </div>

        <!-- এক্সিবিশনের বিস্তারিত টেবিল -->
        <div class="mb-8 relative z-10">
            <h2 class="text-xs font-bold uppercase tracking-[0.2em] text-[#2c6461] mb-3">Exhibition Allocation Details</h2>
            <table class="w-full border-collapse border border-[#c3d1cd] text-sm">
                <tbody>
                    <tr class="border-b border-[#dce5e3]">
                        <td class="bg-[#f3f6f5] font-semibold text-xs text-[#4f6360] px-4 py-3 w-1/3">Agreement Reference</td>
                        <td class="px-4 py-3 font-mono font-bold text-[#1a2423]"><?= $agreementNo ?></td>
                    </tr>
                    <tr class="border-b border-[#dce5e3]">
                        <td class="bg-[#f3f6f5] font-semibold text-xs text-[#4f6360] px-4 py-3">Exhibition Title</td>
                        <td class="px-4 py-3 font-bold text-[#1a2423]"><?= htmlspecialchars($ex['title']) ?></td>
                    </tr>
                    <tr class="border-b border-[#dce5e3]">
                        <td class="bg-[#f3f6f5] font-semibold text-xs text-[#4f6360] px-4 py-3">Allocated 3D Hall</td>
                        <td class="px-4 py-3 text-[#1a2423]"><?= htmlspecialchars($hallLabel) ?></td>
                    </tr>
                    <tr class="border-b border-[#dce5e3]">
                        <td class="bg-[#f3f6f5] font-semibold text-xs text-[#4f6360] px-4 py-3">Approval Status</td>
                        <td class="px-4 py-3 font-bold text-[#2c6461]">APPROVED & LIVE</td>
                    </tr>
                    <tr>
                        <td class="bg-[#f3f6f5] font-semibold text-xs text-[#4f6360] px-4 py-3 align-top">Curatorial Statement</td>
                        <td class="px-4 py-3 text-xs text-[#4f6360] leading-relaxed">
                            <?= nl2br(htmlspecialchars($ex['description'] ?: 'Standard virtual exhibition hosting terms apply.')) ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- শর্তাবলী (Terms & Conditions) -->
        <div class="mb-12 relative z-10">
            <h2 class="text-xs font-bold uppercase tracking-[0.2em] text-[#2c6461] mb-3">Terms & Conditions</h2>
            <ol class="list-decimal pl-5 space-y-2 text-xs text-[#3b4d4a] leading-relaxed">
                <li><strong>Authorized Use:</strong> The allocated 3D exhibition hall is granted exclusively for hosting the approved exhibition titled <em>"<?= htmlspecialchars($ex['title']) ?>"</em>.</li>
                <li><strong>Content Guidelines:</strong> The Organizer agrees to shortlist and display only original, lawful, and copyright-compliant artworks or photographs.</li>
                <li><strong>Jury & Evaluation:</strong> The Organizer is responsible for appointing authorized Judges and ensuring fair scoring within the assigned exhibition wing.</li>
                <li><strong>Platform Integrity:</strong> ExhibitionFlow reserves the right to suspend or revoke access if any violation of platform rules or community guidelines occurs.</li>
                <li><strong>Validity:</strong> This digitally generated agreement serves as official proof of approval for both the <strong>Admin Copy</strong> and <strong>Organizer Copy</strong>.</li>
            </ol>
        </div>

        <!-- স্বাক্ষর অংশ -->
        <div class="grid grid-cols-2 gap-12 pt-10 mt-10 relative z-10">
            <div>
                <div class="border-b border-[#1a2423] h-10 mb-2 flex items-end pb-1">
                    <span class="font-serif-title italic text-lg text-[#2c6461]">Approved Digitally</span>
                </div>
                <p class="text-xs font-bold text-[#1a2423]">Super Admin</p>
                <p class="text-[11px] text-[#556966]">ExhibitionFlow Platform Authority</p>
            </div>
            <div>
                <div class="border-b border-[#1a2423] h-10 mb-2 flex items-end pb-1">
                    <span class="font-serif-title italic text-lg text-[#9e763e]"><?= htmlspecialchars($ex['organizer_name']) ?></span>
                </div>
                <p class="text-xs font-bold text-[#1a2423]">Authorized Organizer</p>
                <p class="text-[11px] text-[#556966]"><?= htmlspecialchars($orgDisplay) ?></p>
            </div>
        </div>

        <!-- ফুটার -->
        <div class="absolute bottom-8 left-12 right-12 border-t border-[#e1eae8] pt-3 flex items-center justify-between text-[10px] text-[#798c89]">
            <span>Document: <?= $copyType ?> COPY • Ref: <?= $agreementNo ?></span>
            <span>Generated by ExhibitionFlow Digital Pavilion • <?= date('Y') ?></span>
        </div>
    </div>

</body>
</html>