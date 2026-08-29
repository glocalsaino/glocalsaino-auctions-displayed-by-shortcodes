/* global glocalsainoAuction */
jQuery( document ).ready( function ( $ ) {

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    function pad( n ) {
        return n < 10 ? '0' + n : String( n );
    }

    function formatCountdown( secs ) {
        if ( secs <= 0 ) return '00:00:00';
        var days    = Math.floor( secs / 86400 );
        var hours   = Math.floor( ( secs % 86400 ) / 3600 );
        var minutes = Math.floor( ( secs % 3600 ) / 60 );
        var seconds = secs % 60;
        return days > 0
            ? days + 'd ' + pad( hours ) + ':' + pad( minutes ) + ':' + pad( seconds )
            : pad( hours ) + ':' + pad( minutes ) + ':' + pad( seconds );
    }

    function closeAuction() {
        $( '#gsads-auction-form' ).slideUp( 400 );
        $( '.gsads-bid-btn, .gsads-instant-btn' ).prop( 'disabled', true );
        $( '.gsads-auction-status' )
            .removeClass( 'gsads-active gsads-upcoming' )
            .addClass( 'gsads-ended' )
            .text( glocalsainoAuction.i18n.ended );
    }

    // -------------------------------------------------------------------------
    // End countdown timer
    // -------------------------------------------------------------------------

    var $timer = $( '#gsads-countdown-timer' );

    if ( $timer.length ) {
        var remaining    = parseInt( $timer.data( 'remaining' ), 10 );
        var timerInterval;

        function tick() {
            if ( remaining <= 0 ) {
                $timer.text( glocalsainoAuction.i18n.ended );
                clearInterval( timerInterval );
                closeAuction();
                return;
            }
            $timer.text( formatCountdown( remaining ) );
            remaining--;
        }

        tick();
        timerInterval = setInterval( tick, 1000 );
    }

    // -------------------------------------------------------------------------
    // Start countdown timer (upcoming auctions)
    // -------------------------------------------------------------------------

    var $startTimer = $( '#gsads-start-countdown-timer' );

    if ( $startTimer.length ) {
        var startRemaining = parseInt( $startTimer.data( 'start-remaining' ), 10 );

        if ( startRemaining > 0 ) {
            $startTimer.text( formatCountdown( startRemaining ) );
            startRemaining--;

            var startInterval = setInterval( function () {
                if ( startRemaining <= 0 ) {
                    clearInterval( startInterval );
                    window.location.reload();
                    return;
                }
                $startTimer.text( formatCountdown( startRemaining ) );
                startRemaining--;
            }, 1000 );
        }
    }

    // -------------------------------------------------------------------------
    // Bid form submission
    // -------------------------------------------------------------------------

    $( '#gsads-auction-form' ).on( 'submit', function ( e ) {
        e.preventDefault();
        submitBid( $( this ), null );
    } );

    // Instant-close button (buy-it-now / direct-award): fills the amount field and submits
    $( '.gsads-instant-btn' ).on( 'click', function () {
        var instant = $( this ).data( 'instant' );
        var $form   = $( '#gsads-auction-form' );
        $form.find( 'input[name="bid_amount"]' ).val( instant );
        submitBid( $form, parseFloat( instant ) );
    } );

    function submitBid( $form, forcedAmount ) {
        var $btn   = $form.find( '.gsads-bid-btn' );
        var $msg   = $form.find( '.gsads-bid-response' );
        var $input = $form.find( 'input[name="bid_amount"]' );

        $btn.prop( 'disabled', true ).text( glocalsainoAuction.i18n.placing );
        $( '.gsads-instant-btn' ).prop( 'disabled', true );
        $msg.html( '' );

        var postData = $form.serialize() + '&security=' + glocalsainoAuction.nonce;

        $.post( glocalsainoAuction.ajax_url, postData )
            .done( function ( response ) {
                if ( response.success ) {
                    $msg.html( '<span class="gsads-success">' + response.message + '</span>' );

                    if ( response.current_bid ) {
                        $( '#gsads-current-bid-amount' ).html( response.current_bid );
                    }

                    if ( response.max_next_bid !== undefined ) {
                        // Reverse auction: next offer must be lower than this
                        var newMax = parseFloat( response.max_next_bid ).toFixed( 2 );
                        $input.attr( 'max', newMax ).attr( 'placeholder', newMax );
                    } else if ( response.min_next_bid !== undefined ) {
                        // Direct auction: next bid must be at least this (respects the minimum increment)
                        var newMin = parseFloat( response.min_next_bid ).toFixed( 2 );
                        $input.attr( 'min', newMin ).attr( 'placeholder', newMin );
                    } else if ( response.bid_amount ) {
                        // Fallback if the server didn't send min_next_bid for some reason
                        var fallbackMin = parseFloat( response.bid_amount ).toFixed( 2 );
                        $input.attr( 'min', fallbackMin ).attr( 'placeholder', fallbackMin );
                    }

                    $input.val( '' );

                    // Instant close triggered: close auction immediately
                    if ( response.auction_ended ) {
                        closeAuction();
                    } else {
                        $( '.gsads-instant-btn' ).prop( 'disabled', false );
                    }
                } else {
                    $msg.html( '<span class="gsads-error">' + response.message + '</span>' );
                    $( '.gsads-instant-btn' ).prop( 'disabled', false );
                }
            } )
            .fail( function () {
                $msg.html( '<span class="gsads-error">' + glocalsainoAuction.i18n.ajax_error + '</span>' );
                $( '.gsads-instant-btn' ).prop( 'disabled', false );
            } )
            .always( function () {
                if ( ! $form.closest( '.gsads-auction-box' ).find( '.gsads-ended' ).length ) {
                    $btn.prop( 'disabled', false ).text( glocalsainoAuction.i18n.place_bid );
                }
            } );
    }

} );
