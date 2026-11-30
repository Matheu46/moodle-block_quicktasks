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

        // Modal Elements.
        var modalEl = root.querySelector('.modal');
        var editIdInput = modalEl ? modalEl.querySelector('.quicktasks-edit-id') : null;
        var editTitleInput = modalEl ? modalEl.querySelector('.quicktasks-edit-title') : null;
        var editPrioritySelect = modalEl ? modalEl.querySelector('.quicktasks-edit-priority') : null;
        var editStatusSelect = modalEl ? modalEl.querySelector('.quicktasks-edit-status') : null;
        var editDuedateInput = modalEl ? modalEl.querySelector('.quicktasks-edit-duedate') : null;
        var editDescInput = modalEl ? modalEl.querySelector('.quicktasks-edit-desc') : null;
        var btnSaveEdit = modalEl ? modalEl.querySelector('.quicktasks-btn-save-edit') : null;

        var showModal = function() {
            if (window.bootstrap && window.bootstrap.Modal) {
                var bsModal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
                bsModal.show();
            } else {
                modalEl.classList.add('show');
                modalEl.style.display = 'block';
                modalEl.removeAttribute('aria-hidden');
                modalEl.setAttribute('aria-modal', 'true');
                document.body.classList.add('modal-open');
                if (!document.querySelector('.quicktasks-modal-backdrop')) {
                    var backdrop = document.createElement('div');
                    backdrop.className = 'modal-backdrop fade show quicktasks-modal-backdrop';
                    document.body.appendChild(backdrop);
                }
            }
        };

        var hideModal = function() {
            if (window.bootstrap && window.bootstrap.Modal) {
                var bsModal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
                bsModal.hide();
            } else {
                modalEl.classList.remove('show');
                modalEl.style.display = 'none';
                modalEl.setAttribute('aria-hidden', 'true');
                modalEl.removeAttribute('aria-modal');
                document.body.classList.remove('modal-open');
                var backdrop = document.querySelector('.quicktasks-modal-backdrop');
                if (backdrop) {
                    backdrop.remove();
                }
            }
        };

        if (modalEl) {
            var dismissButtons = modalEl.querySelectorAll('[data-bs-dismiss="modal"]');
            dismissButtons.forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    hideModal();
                });
            });

            modalEl.addEventListener('click', function(e) {
                if (e.target === modalEl) {
                    hideModal();
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modalEl.classList.contains('show')) {
                    hideModal();
                }
            });
        }

        var openEditModal = function(card) {
            if (!modalEl || !card) {
                return;
            }

            var taskId = card.getAttribute('data-taskid');
            var title = card.getAttribute('data-title') || '';
            var desc = card.getAttribute('data-description') || '';
            var priority = card.getAttribute('data-priority') || '1';
            var status = card.getAttribute('data-status') || 'todo';
            var duedateIso = card.getAttribute('data-duedate-iso') || '';

            editIdInput.value = taskId;
            editTitleInput.value = title;
            editDescInput.value = desc;
            editPrioritySelect.value = priority;
            editStatusSelect.value = status;
            editDuedateInput.value = duedateIso;

            showModal();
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

            var editBtn = card.querySelector('.quicktasks-card-edit');
            if (editBtn) {
                editBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    openEditModal(card);
                });
            }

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
                draggedCard.setAttribute('data-status', targetStatus);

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
                var duedateInput = root.querySelector('.quicktasks-input-duedate');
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
                var duedate = 0;

                if (duedateInput && duedateInput.value) {
                    var parsedDate = new Date(duedateInput.value + 'T23:59:59');
                    if (!isNaN(parsedDate.getTime())) {
                        duedate = Math.floor(parsedDate.getTime() / 1000);
                    }
                }

                var request = {
                    methodname: 'block_quicktasks_create_task',
                    args: {
                        title: title,
                        description: desc,
                        courseid: courseId,
                        status: status,
                        priority: priority,
                        duedate: duedate
                    }
                };

                Ajax.call([request])[0].then(function(res) {
                    if (res && res.success) {
                        window.location.reload();
                    }
                }).catch(Notification.exception);
            });
        }

        // Save Edit Modal Submission.
        if (btnSaveEdit) {
            btnSaveEdit.addEventListener('click', function() {
                var taskId = parseInt(editIdInput.value, 10);
                var title = (editTitleInput.value || '').trim();
                if (!title) {
                    editTitleInput.focus();
                    return;
                }

                var priority = parseInt(editPrioritySelect.value, 10);
                var status = editStatusSelect.value;
                var desc = (editDescInput.value || '').trim();
                var duedate = 0;

                if (editDuedateInput && editDuedateInput.value) {
                    var parsedDate = new Date(editDuedateInput.value + 'T23:59:59');
                    if (!isNaN(parsedDate.getTime())) {
                        duedate = Math.floor(parsedDate.getTime() / 1000);
                    }
                }

                var request = {
                    methodname: 'block_quicktasks_update_task',
                    args: {
                        taskid: taskId,
                        title: title,
                        description: desc,
                        priority: priority,
                        status: status,
                        duedate: duedate
                    }
                };

                Ajax.call([request])[0].then(function(res) {
                    if (res && res.success) {
                        hideModal();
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
