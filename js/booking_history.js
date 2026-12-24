document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('statusHistoryModal');
    if (!modal) {
        return;
    }

    const content = document.getElementById('statusHistoryContent');
    const closeButton = modal.querySelector('.status-history-close');
    let triggerToRestore = null;

    function appendDetail(container, label, value) {
        const detail = document.createElement('p');
        const labelElement = document.createElement('strong');
        labelElement.textContent = label + ': ';
        detail.append(labelElement, document.createTextNode(value));
        container.appendChild(detail);
    }

    function renderHistory(entries) {
        content.replaceChildren();

        if (!entries.length) {
            content.textContent = 'No status history available.';
            return;
        }

        const timeline = document.createElement('ol');
        timeline.className = 'booking-timeline status-history-timeline';

        entries.forEach(function(entry) {
            const item = document.createElement('li');
            item.className = 'booking-timeline-item';

            const marker = document.createElement('span');
            marker.className = 'booking-timeline-marker';
            marker.setAttribute('aria-hidden', 'true');

            const eventContent = document.createElement('div');
            eventContent.className = 'booking-timeline-content';

            const statusClass = String(entry.new_status || '')
                .toLowerCase()
                .replace(/[^a-z0-9_-]/g, '');
            const badge = document.createElement('span');
            badge.className = 'badge' + (statusClass ? ' badge-' + statusClass : '');
            badge.textContent = entry.new_status || '';

            const changedAt = document.createElement('p');
            changedAt.className = 'booking-timeline-date';
            changedAt.textContent = entry.changed_at_display || '';

            eventContent.appendChild(badge);
            eventContent.appendChild(changedAt);
            appendDetail(eventContent, 'Previous status', entry.old_status || 'Initial status');
            appendDetail(eventContent, 'New status', entry.new_status || '');
            appendDetail(eventContent, 'Changed by', entry.changed_by_name || 'Unknown');
            if (entry.remarks) {
                appendDetail(eventContent, 'Remarks', entry.remarks);
            }

            item.append(marker, eventContent);
            timeline.appendChild(item);
        });

        content.appendChild(timeline);
    }

    async function loadHistory(trigger) {
        content.textContent = 'Loading status history...';
        content.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(trigger.dataset.historyUrl, {
                headers: { Accept: 'application/json' }
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.error || 'Unable to load status history.');
            }
            if (!Array.isArray(result.history)) {
                throw new Error('Invalid booking history response.');
            }

            renderHistory(result.history);
        } catch (error) {
            content.textContent = 'Unable to load status history. Please try again.';
            console.error('Unable to load booking status history.', error);
        } finally {
            content.removeAttribute('aria-busy');
        }
    }

    document.querySelectorAll('.booking-history-trigger').forEach(function(trigger) {
        trigger.addEventListener('click', function() {
            triggerToRestore = trigger;
            modal.hidden = false;
            document.body.classList.add('status-history-open');
            closeButton.focus();
            loadHistory(trigger);
        });
    });

    function closeHistory() {
        modal.hidden = true;
        document.body.classList.remove('status-history-open');
        if (triggerToRestore) {
            triggerToRestore.focus();
        }
    }

    closeButton.addEventListener('click', closeHistory);
    modal.addEventListener('click', function(event) {
        if (event.target === modal) {
            closeHistory();
        }
    });
    modal.addEventListener('keydown', function(event) {
        if (event.key === 'Tab') {
            event.preventDefault();
            closeButton.focus();
        }
    });
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && !modal.hidden) {
            closeHistory();
        }
    });
});
