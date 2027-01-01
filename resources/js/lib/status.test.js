import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { STATUS_DOMAINS, statusOf } from './status.js';

const ENUMS = {
    block: 'BlockStatus', comment: 'CommentStatus', consultation: 'ConsultationStatus', defense: 'DefenseStatus',
    defenseVerdict: 'DefenseVerdict', deliverable: 'DeliverableStatus', deliverableVersion: 'DeliverableVersionStatus',
    evidenceVerification: 'EvidenceVerificationStatus', feedback: 'FeedbackStatus', gate: 'GateStatus',
    logbook: 'LogbookStatus', milestone: 'MilestoneStatus', obeReport: 'ObeReportStatus', originality: 'OriginalityStatus',
    project: 'ProjectStatus', proposal: 'ProposalStatus', student: 'StudentStatus', revisionRequest: 'RevisionRequestStatus', task: 'TaskColumn',
    taskPriority: 'TaskPriority', team: 'TeamStatus',
};

test('every case of every status enum has a tone', () => {
    for (const [domain, name] of Object.entries(ENUMS)) {
        const php = readFileSync(new URL(`../../../app/Enums/${name}.php`, import.meta.url), 'utf8');
        const cases = [...php.matchAll(/case \w+\s*=\s*'([^']+)'/g)].map((m) => m[1]);

        assert.deepEqual(Object.keys(STATUS_DOMAINS[domain]).sort(), cases.sort(), name);
    }
});

test('an unknown value still has words and a neutral tone', () => {
    assert.deepEqual(statusOf('team', 'on_hold'), { tone: 'neutral', key: 'status.team.on_hold', label: 'On hold' });
});
