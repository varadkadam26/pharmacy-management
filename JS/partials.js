// PharmacyX Shared Header Dropdown
function dropdownmenu() {
    var dropdown = document.getElementById('prof_dropdown');
    if (!dropdown) return;
    dropdown.style.display = (dropdown.style.display === 'block') ? 'none' : 'block';
}

// Close the dropdown when clicking outside the profile widget
window.addEventListener('click', function (event) {
    if (!event.target.closest('.user_profile')) {
        var dropdown = document.getElementById('prof_dropdown');
        if (dropdown && dropdown.style.display === 'block') {
            dropdown.style.display = 'none';
        }
    }
});
