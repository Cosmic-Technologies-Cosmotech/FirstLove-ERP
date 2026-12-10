const navigation = document.querySelector('.db-mobile-navigation');

if (navigation) {
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && navigation.open) {
            navigation.open = false;
            navigation.querySelector('summary').focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (navigation.open && !navigation.contains(event.target)) navigation.open = false;
    });
}
