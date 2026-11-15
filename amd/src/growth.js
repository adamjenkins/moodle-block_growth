// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Growth block: refresh the plant after a manual completion toggle, and dismiss the celebration.
 *
 * @module     block_growth/growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import CourseEvents from 'core_course/events';
import Fragment from 'core/fragment';
import Notification from 'core/notification';
import Templates from 'core/templates';

/** @type {Set<number>} Block contexts already initialised. */
const initialised = new Set();

/**
 * Re-render the plant in one live region.
 *
 * @param {HTMLElement} region
 * @param {number} contextid
 * @returns {Promise}
 */
const refresh = (region, contextid) => Fragment.loadFragment('block_growth', 'plant', contextid, {})
    // A jQuery promise: its then() receives both html and js, which a native Promise would drop.
    .then((html, js) => Templates.replaceNodeContents(region, html, js))
    .catch(Notification.exception);

/**
 * Store the dismissal and remove the celebration.
 *
 * @param {HTMLElement} button
 * @returns {Promise}
 */
const dismiss = (button) => {
    const celebration = button.closest('[data-region="block_growth-celebration"]');
    if (celebration) {
        celebration.remove();
    }
    return Promise.resolve(Ajax.call([{
        methodname: 'core_user_update_user_preferences',
        args: {preferences: [{type: button.dataset.preference, value: '1'}]},
    }])[0]).catch(Notification.exception);
};

/**
 * Initialise one Growth block.
 *
 * @param {number} contextid Block context id.
 */
export const init = (contextid) => {
    if (initialised.has(contextid)) {
        return;
    }
    initialised.add(contextid);
    const region = document.querySelector(`[data-region="block_growth-live"][data-contextid="${contextid}"]`);
    if (!region) {
        return;
    }
    region.addEventListener('click', (e) => {
        const button = e.target.closest('[data-action="block_growth-dismiss"]');
        if (button) {
            e.preventDefault();
            dismiss(button);
        }
    });
    document.addEventListener(CourseEvents.manualCompletionToggled, () => {
        refresh(region, contextid);
    });
};
