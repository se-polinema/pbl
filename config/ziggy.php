<?php

/*
| Route names sent to the browser, by audience (PRD-03, SEC-19). A route is
| listed in the group that matches its middleware; a test enforces that, so add
| new named routes here.
*/

return [
    'groups' => [
        'public' => [
            'showcase.home', 'showcase.browse', 'showcase.show', 'showcase.clap',
            'login', 'login.*', 'auth.google', 'auth.google.callback', 'auth.google.demo', 'auth.google.demo.store',
            'password.request', 'password.email', 'password.reset', 'password.store',
        ],

        'app' => [
            'dashboard', 'my.*', 'semester.update', 'profile.*', 'notifications.*',
            'logout', 'verification.*', 'password.confirm', 'password.update',
            'blocks.index', 'blocks.show',
            'projects.index', 'projects.create', 'projects.store', 'projects.show', 'projects.revise', 'projects.resubmit', 'projects.follow', 'projects.unfollow',
            'teams.index', 'teams.create', 'teams.store', 'teams.show', 'teams.join', 'teams.leave',
            'teams.members.remove', 'teams.project.assign', 'teams.leadership.transfer',
            'tasks.*', 'milestones.index', 'milestones.show', 'checklist-items.toggle', 'milestone-feedbacks.*',
            'deliverables.index', 'deliverables.store', 'deliverables.show', 'deliverables.files.show',
            'rubrics.index', 'rubrics.show', 'assessments.show', 'assessments.attainments',
            'logbooks.index', 'logbooks.activities.*', 'logbooks.evidence.*', 'logbooks.marks.*', 'logbooks.submit',
            'consultations.index', 'consultations.store', 'consultations.cancel',
            'peer-assessments.*', 'self-assessments.*', 'reflections.*', 'contributions.show',
            'defense.show', 'expo.show', 'expo.feedback', 'originality.*', 'teaching-evaluations.*',
            'showcase.comments.store',
        ],

        'staff' => [
            'approvals.index', 'review.index', 'blocks.create', 'blocks.store', 'blocks.enroll', 'blocks.enroll-class', 'blocks.enrollments.class', 'blocks.lecturers.classes', 'blocks.clone', 'classes.*',
            'students.*', 'proposals.*', 'teams.members.assign',
            'milestones.open', 'milestones.close', 'milestones.feedback.add', 'milestone-gates.*',
            'deliverables.revision', 'deliverables.accept', 'deliverables.reject',
            'rubrics.store', 'rubrics.update', 'assessments.store',
            'logbooks.reviews.*', 'logbooks.reopen', 'logbook-weeks.*', 'consultations.hold', 'contributions.recalculate',
            'analytics.*', 'defense.schedule', 'defense.score', 'defense.verdict', 'expo.industry-feedback',
            'obe-reports.*', 'reports.*',
            'showcase.publish', 'showcase.feature', 'showcase.unfeature', 'showcase.moderation',
            'showcase.comments.approve', 'showcase.comments.reject',
        ],

        'admin' => ['admin.*', 'audit-log.*'],
    ],
];
