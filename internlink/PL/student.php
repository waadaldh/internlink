<?php
require_once 'includes/bootstrap.php';

use InternLink\PL\Api\OpportunityService;
use InternLink\PL\Api\ApplicationService;
use InternLink\PL\Helpers\Auth;

Auth::requireRole('student');

$opportunityService = new OpportunityService();
$opportunities = $opportunityService->getAll();
$applications = (new ApplicationService())->getForStudent(Auth::userId());

// Opportunities this student already applied to (to show "Applied" instead of the Apply button)
$appliedIds = array_map(fn($a) => $a->opportunityId, $applications);
$tab = ($_GET['tab'] ?? '') === 'apps' ? 'apps' : 'opps';

$title = 'Internships';
$active = 'student.php';
require 'includes/header.php';
?>
<h1>Internships</h1>
<p class="sub">Welcome, <?= e($_SESSION['name']) ?></p>
<div class="card table-wrap">
  <div class="tabs">
    <button class="<?= $tab === 'opps' ? 'on' : '' ?>" onclick="openTab(this,'s1')">Opportunities</button>
    <button class="<?= $tab === 'apps' ? 'on' : '' ?>" onclick="openTab(this,'s2')">My Applications (<?= count($applications) ?>)</button>
  </div>

  <div class="tab <?= $tab === 'opps' ? 'on' : '' ?>" id="s1">
    <table>
      <tr><th>Company</th><th>Position</th><th>City</th><th>Min GPA</th><th>Deadline</th><th></th></tr>
      <?php foreach ($opportunities as $o): ?>
      <tr>
        <td><?= e($o->companyName) ?></td>
        <td><?= e($o->position) ?></td>
        <td><?= e($o->city) ?></td>
        <td><?= number_format($o->minGpa, 2) ?></td>
        <td><?= fmtDate($o->deadline) ?></td>
        <td>
          <?php if (in_array($o->opportunityId, $appliedIds, true)): ?>
            <span class="badge st-submitted">Applied</span>
          <?php elseif (!$opportunityService->isOpen($o)): ?>
            <span class="badge st-rejected">Closed</span>
          <?php else: ?>
            <a href="apply.php?id=<?= $o->opportunityId ?>" class="btn sm">Apply</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$opportunities): ?><tr><td colspan="6">No opportunities yet.</td></tr><?php endif; ?>
    </table>
  </div>

  <div class="tab <?= $tab === 'apps' ? 'on' : '' ?>" id="s2">
    <table>
      <tr><th>Company</th><th>Position</th><th>Applied on</th><th>Status</th><th>Company note</th></tr>
      <?php foreach ($applications as $a): ?>
      <tr>
        <td><?= e($a->companyName) ?></td>
        <td><?= e($a->position) ?></td>
        <td><?= fmtDate($a->appliedAt) ?></td>
        <td><span class="badge <?= statusClass($a->status) ?>"><?= e($a->status) ?></span></td>
        <td><?= $a->companyNote ? e($a->companyNote) : '&mdash;' ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$applications): ?><tr><td colspan="5">You have not applied yet.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
