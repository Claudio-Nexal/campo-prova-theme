@extends('layouts.app')

@section('content')

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    .nomi-body {
        width: 100vw;
        height: 100vh;
        background: #000;
        display: flex;
        justify-content: center;
        align-items: center;
        overflow: hidden;
        position: relative;
        cursor: pointer;
        transition: background 0.5s ease;
    }

    .nomi-face {
        display: flex;
        gap: 10vw;
        align-items: center;
        justify-content: center;
    }

    .eye {
        width: 80px;
        height: 80px;
        background: transparent;
        border-radius: 50%;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .pupil {
        width: 5vw;
        height: 20vh;
        background: transparent;
        border-radius: 2.5vw;
        position: relative;
        border: 3px solid #ffffff;
        box-shadow: 0 0 15px rgba(255, 255, 255, 0.2);
    }

    .pupil::after {
        content: '';
        display: none;
    }

</style>

<div class="nomi-body" id="nomiBody">
    <div class="nomi-face" id="nomiFace">
        <div class="eye">
            <div class="pupil" id="leftPupil"></div>
        </div>
        <div class="eye">
            <div class="pupil" id="rightPupil"></div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script>
    const leftPupil = document.getElementById('leftPupil');
    const rightPupil = document.getElementById('rightPupil');

    // Timeline GSAP che va in loop
    const tl = gsap.timeline({ repeat: -1 });

    tl
        // Posizione iniziale (centro)
        .set([leftPupil, rightPupil], { x: 0, y: 0 })
        .to([leftPupil, rightPupil], { duration: 0.5, ease: "power2.inOut" })
        
        // Guarda a sinistra
        .to([leftPupil, rightPupil], { 
            duration: 0.8, 
            x: -30, 
            ease: "power2.inOut" 
        })
        .to([leftPupil, rightPupil], { duration: 0.5 })
        
        // Guarda a destra
        .to([leftPupil, rightPupil], { 
            duration: 0.8, 
            x: 30, 
            ease: "power2.inOut" 
        })
        .to([leftPupil, rightPupil], { duration: 0.5 })
        
        // Guarda in alto
        .to([leftPupil, rightPupil], { 
            duration: 0.8, 
            x: 0,
            y: -30, 
            ease: "power2.inOut" 
        })
        .to([leftPupil, rightPupil], { duration: 0.5 })
        
        // Guarda in basso
        .to([leftPupil, rightPupil], { 
            duration: 0.8, 
            y: 30, 
            ease: "power2.inOut" 
        })
        .to([leftPupil, rightPupil], { duration: 0.5 })
        
        // Blink (chiudi gli occhi)
        .to([leftPupil, rightPupil], { 
            duration: 0.1, 
            scaleY: 0.1,
            ease: "power2.in" 
        })
        .to([leftPupil, rightPupil], { 
            duration: 0.1, 
            scaleY: 1,
            ease: "power2.out" 
        })
        
        // Torna al centro
        .to([leftPupil, rightPupil], { 
            duration: 0.8, 
            x: 0,
            y: 0, 
            ease: "power2.inOut" 
        })
        .to([leftPupil, rightPupil], { duration: 1 });
</script>

@endsection
