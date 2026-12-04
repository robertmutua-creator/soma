<div class="data">
    <div class="form">
        <form id="scores">
            <input id="token" type="hidden" name="_token" value="<?= htmlspecialchars($token ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <label for="years">Academic Years</label>
            <select name="year_id" id="years">
                <option value="">-- Select Academic Year --</option>
                <?php foreach ($years ?? [] as $year): ?>
                    <option value="<?= htmlspecialchars($year['id']) ?>">
                        <?= htmlspecialchars($year['year']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="assessment">Assessments</label>
            <select name="assessment_id" id="assessment">
                <option value="">-- Select Assessment --</option>
                <?php foreach ($assessments ?? [] as $record): ?>
                    <option value="<?= htmlspecialchars((string) $record['id'], ENT_QUOTES, 'UTF-8') ?>" data-type="<?= htmlspecialchars((string) ($record['type'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars((string) $record['start_date'], ENT_QUOTES, 'UTF-8') . '-' . htmlspecialchars($record['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="max">Maximum Score</label>
            <input type="number" name="max" id="max">
            <label for="subject">Subjects</label>
            <select name="subject_id" id="subject">
                <option value="">-- Select Subject --</option>
                <?php foreach ($subjects ?? [] as $sub): ?>
                    <option value="<?= htmlspecialchars((string) $sub['id'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars((string) $sub['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="optionals" id="optionals">
                <label for="strand">Strands</label>
                <select name="strand_id" id="strand">
                    <option value="">-- Select Strand --</option>
                </select>

                <label for="substrand">Substrand</label>
                <select name="substrand_id" id="substrand">
                    <option value="">-- Select Substrand --</option>
                </select>
                <label for="slo">Specific Learning Outcome (SLO)</label>
                <input type="text" name="slo" id="slo" placeholder="E.g To create a spreadsheet file." maxlength="255">
            </div>

            <label for="class">Classes</label>
            <select name="class_id" id="class" onchange="loadStudents()">
                <option value="">-- Select Class --</option>
                <?php foreach ($classes ?? [] as $cls): ?>
                    <option value="<?= htmlspecialchars((string) $cls['id'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars((string) $cls['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" id="uploadScores">Upload Scores</button>
        </form>
    </div>

    <div class="table">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Adm</th>
                    <th>Name</th>
                    <th>Score</th>
                    <th>Percentage</th>
                    <th>Level</th>
                </tr>
            </thead>
            <tbody id="scoresBody">
                <tr>
                    <td colspan="4">Select a class to load students.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>