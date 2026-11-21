/**
 * AMD module for block_quicktasks Kanban board view.
 *
 * @module     block_quicktasks/kanban
 * @copyright  2026 Matheus Mathias
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax', 'core/notification', 'core/str'], function(Ajax, Notification, Str) {
    'use strict';

    /**
     * Initializes the kanban board drag-and-drop and actions.
     *
     * @param {string} rootId
     */
    var init = function(rootId) {
        var root = document.getElementById(rootId);
        if (!root) {
            return;
        }

        var courseFilter = root.querySelector('.quicktasks-course-filter');
        if (courseFilter) {
            courseFilter.addEventListener('change', function() {
                var cid = courseFilter.value;
                var url = new URL(window.location.href);
                url.searchParams.set('courseid', cid);
                window.location.href = url.toString();
            });
        }

        var updateCounters = function() {
            var columns = root.querySelectorAll('.quicktasks-column');
            columns.forEach(function(col) {
                var count = col.querySelectorAll('.quicktasks-card').length;
                var badge = col.querySelector('.column-counter');
                if (badge) {
                    badge.textContent = count;
                }
            });
        };

        // Drag and Drop Handling.
        var draggedCard = null;

        var bindCardEvents = function(card) {
            card.addEventListener('dragstart', function(e) {
                draggedCard = card;
                card.classList.add('dragging');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', card.getAttribute('data-taskid'));
            });

            card.addEventListener('dragend', function() {
                card.classList.remove('dragging');
                draggedCard = null;
            });

            var deleteBtn = card.querySelector('.quicktasks-card-delete');
            if (deleteBtn) {
                deleteBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    var taskId = parseInt(deleteBtn.getAttribute('data-taskid'), 10);
                    Str.get_string('deletetaskconfirm', 'block_quicktasks').then(function(confirmMsg) {
                        if (confirm(confirmMsg)) {
                            var request = {
                                methodname: 'block_quicktasks_delete_task',
                                args: {taskid: taskId}
                            };
                            return Ajax.call([request])[0].then(function(res) {
                                if (res && res.success) {
                                    card.remove();
                                    updateCounters();
                                }
                            });
                        }
                    }).catch(Notification.exception);
                });
            }
        };

        var cards = root.querySelectorAll('.quicktasks-card');
        cards.forEach(function(card) {
            bindCardEvents(card);
        });

        var dropzones = root.querySelectorAll('.quicktasks-column-cards');
        dropzones.forEach(function(zone) {
            zone.addEventListener('dragover', function(e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                zone.classList.add('drag-over');
            });

            zone.addEventListener('dragleave', function() {
                zone.classList.remove('drag-over');
            });

            zone.addEventListener('drop', function(e) {
                e.preventDefault();
                zone.classList.remove('drag-over');

                if (!draggedCard) {
                    return;
                }

                var targetStatus = zone.getAttribute('data-status');
                var taskId = parseInt(draggedCard.getAttribute('data-taskid'), 10);

                zone.appendChild(draggedCard);

                var titleEl = draggedCard.querySelector('.quicktasks-card-title');
                if (titleEl) {
                    if (targetStatus === 'done') {
                        titleEl.classList.add('text-decoration-line-through', 'text-muted');
                    } else {
                        titleEl.classList.remove('text-decoration-line-through', 'text-muted');
                    }
                }

                updateCounters();

                var request = {
                    methodname: 'block_quicktasks_update_task_status',
                    args: {
                        taskid: taskId,
                        status: targetStatus
                    }
                };

                Ajax.call([request])[0].catch(function(err) {
                    Notification.exception(err);
                });
            });
        });

        // Add Card Form Submission.
        var submitBtn = root.querySelector('.quicktasks-btn-submit-card');
        if (submitBtn) {
            submitBtn.addEventListener('click', function() {
                var titleInput = root.querySelector('.quicktasks-input-title');
                var prioritySelect = root.querySelector('.quicktasks-select-priority');
                var statusSelect = root.querySelector('.quicktasks-select-status');
                var descInput = root.querySelector('.quicktasks-input-desc');

                var title = (titleInput.value || '').trim();
                if (!title) {
                    titleInput.focus();
                    return;
                }

                var courseId = parseInt(root.getAttribute('data-courseid') || '0', 10);
                var status = statusSelect.value;
                var priority = parseInt(prioritySelect.value, 10);
                var desc = (descInput.value || '').trim();

                var request = {
                    methodname: 'block_quicktasks_create_task',
                    args: {
                        title: title,
                        description: desc,
                        courseid: courseId,
                        status: status,
                        priority: priority
                    }
                };

                Ajax.call([request])[0].then(function(res) {
                    if (res && res.success) {
                        window.location.reload();
                    }
                }).catch(Notification.exception);
            });
        }
    };

    return {
        init: init
    };
});
