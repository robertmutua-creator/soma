<div class="data">
    <div class="form">
        <form id="reportsForm">
            <input id="token" type="hidden" name="_token" value="<?= htmlspecialchars((string) ($token ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <label for="years">Academic Years</label>
            <select name="year_id" id="years">
                <option value="">-- Select Academic Year --</option>
                <?php foreach ($years ?? [] as $year): ?>
                    <option value="<?= htmlspecialchars((string) $year['id'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars((string) $year['year'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="assessment">Assessments</label>
            <select name="assessment_id" id="assessment">
                <option value="">-- Select Assessment --</option>
                <?php foreach ($assessments ?? [] as $record): ?>
                    <?php if (($record['type'] ?? '') === 'summative'): ?>
                        <option value="<?= htmlspecialchars((string) $record['id'], ENT_QUOTES, 'UTF-8') ?>" data-type="<?= htmlspecialchars((string) ($record['type'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars((string) $record['name'] . '-' . $record['start_date'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>

            <label for="class">Classes</label>
            <select name="class_id" id="class">
                <option value="">-- Select Class --</option>
                <?php foreach ($classes ?? [] as $cls): ?>
                    <option value="<?= htmlspecialchars((string) $cls['id'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars((string) $cls['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="button" id="generateReport">Generate Report</button>
            <button type="button" id="printReport">Print Report</button>
            <button type="button" id="printIndividualReports">Print Individual Reports</button>
        </form>
    </div>

    <!-- <div id="reportMessage" role="status" aria-live="polite"></div> -->

    <div class="table"
        id="reportMeta"
        data-school-name="<?= htmlspecialchars((string) ($school['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
        data-school-address="<?= htmlspecialchars((string) ($school['address'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
        data-school-logo="<?= htmlspecialchars((string) ($school['logo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <table id="summativeMatrixTable">
            <thead id="matrixHead">
                <tr>
                    <th>#</th>
                    <th>Adm</th>
                    <th>Name</th>
                    <th>Average</th>
                </tr>
            </thead>
            <tbody id="matrixBody">
                <tr>
                    <td colspan="4">Select an academic year, summative assessment, and class to generate the report.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>