( function () {
    var radios = document.querySelectorAll( '.glocalsaino-type-radio' );

    function toggleLabels() {
        var reverse = document.querySelector( '.glocalsaino-type-radio[value="reverse"]' ).checked;
        document.querySelectorAll( '.glocalsaino-label-direct' ).forEach( function ( el ) {
            el.style.display = reverse ? 'none' : '';
        } );
        document.querySelectorAll( '.glocalsaino-label-reverse' ).forEach( function ( el ) {
            el.style.display = reverse ? '' : 'none';
        } );
    }

    radios.forEach( function ( r ) { r.addEventListener( 'change', toggleLabels ); } );
    toggleLabels();

    // Toggle the closing-date field based on the "No closing date" checkbox.
    var noEndDateCheckbox = document.getElementById( '_auction_no_end_date' );
    var endDateWrap       = document.getElementById( 'glocalsaino-end-date-wrap' );

    function toggleEndDate() {
        if ( ! noEndDateCheckbox || ! endDateWrap ) {
            return;
        }
        endDateWrap.style.display = noEndDateCheckbox.checked ? 'none' : '';
    }

    if ( noEndDateCheckbox ) {
        noEndDateCheckbox.addEventListener( 'change', toggleEndDate );
        toggleEndDate();
    }
} )();
