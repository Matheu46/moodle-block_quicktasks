/**
 * AMD module for block_quicktasks in dashboard view.
 *
 * @module     block_quicktasks/block
 * @copyright  2026 Matheus Mathias
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['core/ajax', 'core/notification'], function(Ajax, Notification) {
    'use strict';

    /**
     * Initializes the block events.
     *
     * @param {string} rootId
     */
    var init = function(rootId) {
        var root = document.getElementById(rootId);
        if (!root) {
            return;
        }

        var courseId = parseInt(root.getAttribute('data-courseid') || '0', 10);
        var inputNew = root.querySelector('.quicktasks-input-new');
        var btnAdd = root.querySelector('.quicktasks-btn-add');
        var listContainer = root.querySelector('.quicktasks-list');

        var escapeHtml = function(text) {
            var div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        };

        var bindCheckbox = function(checkbox) {
            if (!checkbox) {
                return;
            }
            checkbox.addEventListener('change', function() {
                var taskId = parseInt(checkbox.getAttribute('data-taskid'), 10);
                var isChecked = checkbox.checked;
                var newStatus = isChecked ? 'done' : 'todo';
                var parentItem = checkbox.closest('.quicktask-item');

                var request = {
                    methodname: 'block_quicktasks_update_task_status',
                    args: {
                        taskid: taskId,
                        status: newStatus
                    }
                };

                Ajax.call([request])[0].then(function(res) {
                    if (res && res.success) {
                        if (isChecked) {
                            parentItem.classList.add('is-done');
                        } else {
                            parentItem.classList.remove('is-done');
                        }
                    } else {
                        checkbox.checked = !isChecked;
                    }
                }).catch(function(err) {
                    checkbox.checked = !isChecked;
                    Notification.exception(err);
                });
            });
        };

        var handleCreate = function() {
            var title = (inputNew.value || '').trim();
            if (!title) {
                return;
            }

            var request = {
                methodname: 'block_quicktasks_create_task',
                args: {
                    title: title,
                    courseid: courseId,
                    status: 'todo',
                    priority: 1
                }
            };

            Ajax.call([request])[0].then(function(response) {
                if (response && response.success) {
                    inputNew.value = '';
                    var emptyNotice = listContainer.querySelector('.quicktasks-empty');
                    if (emptyNotice) {
                        emptyNotice.remove();
                    }

                    var item = document.createElement('div');
                    item.className = 'quicktask-item';
                    item.setAttribute('data-taskid', response.id);
                    item.id = 'quicktask-' + response.id;
                    item.innerHTML = '<div class="form-check d-flex align-items-center mb-0 text-truncate">' +
                        '<input class="form-check-input quicktasks-checkbox me-2" type="checkbox" id="task-check-' +
                        response.id + '" data-taskid="' + response.id + '">' +
                        '<label class="form-check-label text-truncate mb-0" for="task-check-' + response.id + '">' +
                        '<span class="task-priority-indicator priority-normal"></span>' +
                        '<span class="task-title">' + escapeHtml(response.title) + '</span>' +
                        '</label></div>';

                    listContainer.insertBefore(item, listContainer.firstChild);
                    bindCheckbox(item.querySelector('.quicktasks-checkbox'));
                }
            }).catch(Notification.exception);
        };

        if (btnAdd) {
            btnAdd.addEventListener('click', handleCreate);
        }

        if (inputNew) {
            inputNew.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handleCreate();
                }
            });
        }

        var checkboxes = root.querySelectorAll('.quicktasks-checkbox');
        checkboxes.forEach(function(cb) {
            bindCheckbox(cb);
        });
    };

    return {
        init: init
    };
});
