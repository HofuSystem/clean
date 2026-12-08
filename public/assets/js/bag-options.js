document.querySelectorAll('[data-bag-options]').forEach((group) => {
    const tabList = group.querySelector('[role="tablist"]');
    if (!tabList) return;

    const tabs = Array.from(tabList.querySelectorAll('[role="tab"]'));
    const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));

    function selectTab(selectedIndex) {
        tabs.forEach((tab, index) => {
            const selected = index === selectedIndex;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            panels[index].hidden = !selected;
        });
    }

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => selectTab(index));
        tab.addEventListener('keydown', (event) => {
            const direction = getComputedStyle(tabList).direction === 'rtl' ? -1 : 1;
            let nextIndex;

            switch (event.key) {
                case 'ArrowRight':
                    nextIndex = (index + direction + tabs.length) % tabs.length;
                    break;
                case 'ArrowLeft':
                    nextIndex = (index - direction + tabs.length) % tabs.length;
                    break;
                case 'Home':
                    nextIndex = 0;
                    break;
                case 'End':
                    nextIndex = tabs.length - 1;
                    break;
                default:
                    return;
            }

            event.preventDefault();
            selectTab(nextIndex);
            tabs[nextIndex].focus();
        });
    });

    tabList.hidden = false;
});
