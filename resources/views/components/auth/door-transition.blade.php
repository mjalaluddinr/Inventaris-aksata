@props(['variant' => 'startup'])

<div class="login-door-transition login-door-transition--{{ $variant }}" data-login-door-transition
  aria-hidden="true">

  <div class="login-door-interior">
    <div class="login-door-light"></div>

    <div class="login-door-interior-brand">
      <span class="login-door-interior-mark">
        <img src="{{ asset('assets/icon.svg') }}" alt="">
      </span>
      <span>InvenTrack</span>
    </div>

    <div class="login-cabinet">
      <div class="cabinet-frame">
        <div class="cabinet-side cabinet-side--left"></div>
        <div class="cabinet-side cabinet-side--right"></div>
        <div class="cabinet-back"></div>

        <div class="cabinet-compartment cabinet-compartment--top">
          <div class="object cardboard cardboard--one"></div>
          <div class="object cardboard cardboard--two"></div>
          <div class="object book book--one"></div>
          <div class="object book book--two"></div>
          <div class="object book book--three"></div>
          <div class="object toolbox">
            <span class="toolbox-handle"></span>
            <span class="toolbox-lock"></span>
          </div>
          <div class="object small-box"></div>
        </div>

        <div class="cabinet-shelf"></div>

        <div class="cabinet-compartment cabinet-compartment--second">
          <div class="object monitor">
            <span class="monitor-screen"></span>
            <span class="monitor-stand"></span>
          </div>
          <div class="object keyboard"></div>
          <div class="object mouse"></div>
          <div class="object router">
            <span class="router-light"></span>
            <span class="router-light"></span>
            <span class="router-light"></span>
            <span class="router-antenna"></span>
            <span class="router-antenna"></span>
          </div>
          <div class="object cable cable--one"></div>
          <div class="object small-device"></div>
        </div>

        <div class="cabinet-shelf"></div>

        <div class="cabinet-compartment cabinet-compartment--third">
          <div class="object cpu">
            <span class="cpu-front"></span>
            <span class="cpu-button"></span>
            <span class="cpu-port"></span>
          </div>
          <div class="object cardboard cardboard--three"></div>
          <div class="object book book--four"></div>
          <div class="object book book--five"></div>
          <div class="object cable cable--two"></div>
          <div class="object plastic-container">
            <span></span>
          </div>
          <div class="object small-toolbox">
            <span></span>
          </div>
        </div>

        <div class="cabinet-shelf"></div>

        <div class="cabinet-compartment cabinet-compartment--bottom">
          <div class="object large-cardboard"></div>
          <div class="object storage-container">
            <span></span>
          </div>
          <div class="object stacked-box"></div>
          <div class="object cable cable--three"></div>
          <div class="object toolbox toolbox--large">
            <span class="toolbox-handle"></span>
            <span class="toolbox-lock"></span>
          </div>
        </div>

        <div class="cabinet-base"></div>
      </div>
    </div>

    <div class="cabinet-floor"></div>
  </div>

  <div class="login-door-panel login-door-panel--left">
    <span class="login-door-panel-inset"></span>
    <span class="login-door-handle"></span>
    <span class="login-door-hinge login-door-hinge--top"></span>
    <span class="login-door-hinge login-door-hinge--bottom"></span>
  </div>

  <div class="login-door-panel login-door-panel--right">
    <span class="login-door-panel-inset"></span>
    <span class="login-door-handle"></span>
    <span class="login-door-hinge login-door-hinge--top"></span>
    <span class="login-door-hinge login-door-hinge--bottom"></span>
  </div>
</div>

<style>
  @keyframes login-door-open-left {
    0% {
      transform: rotateY(0deg);
    }

    100% {
      transform: rotateY(-115deg);
    }
  }

  @keyframes login-door-open-right {
    0% {
      transform: rotateY(0deg);
    }
    100% {
      transform: rotateY(115deg);
    }
  }

  @keyframes login-door-close-left {
    0% {
      transform: rotateY(-115deg);
    }
    100% {
      transform: rotateY(0deg);
    }
  }

  @keyframes login-door-close-right {
    0% {
      transform: rotateY(115deg);
    }
    100% {
      transform: rotateY(0deg);
    }
  }

  @keyframes login-transition-dismiss {
    to {
      opacity: 0;
      visibility: hidden;
      pointer-events: none;
    }
  }

  @keyframes cabinet-reveal {
    from {
      opacity: 0;
      transform: translate(-50%, 25px) scale(.96);
    }

    to {
      opacity: 1;
      transform: translate(-50%, 0) scale(1);
    }
  }

  @keyframes brand-reveal {
    from {
      opacity: 0;
      transform: translate(-50%, 15px);
    }

    to {
      opacity: 1;
      transform: translate(-50%, 0);
    }
  }

  @keyframes cabinet-item-reveal {
    0% {
      opacity: 0;
      translate: 0 12px;
      scale: .96;
      filter: blur(2px);
    }

    100% {
      opacity: 1;
      translate: 0 0;
      scale: 1;
      filter: blur(0);
    }
  }

  @keyframes cabinet-light {

    0%,
    100% {
      opacity: .35;
    }

    50% {
      opacity: .65;
    }
  }

  @keyframes login-content-arrive {
    from {
      opacity: 0;
      transform: translateY(15px);
    }

    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  .login-door-transition {
    position: fixed;
    z-index: 200;
    inset: 0;
    overflow: hidden;
    background: #004b3d;
    perspective: 2400px;
    perspective-origin: center;
    pointer-events: auto;
    animation: login-transition-dismiss 750ms 3.9s forwards ease-in-out;
  }

  .login-door-transition--logout {
    display: none;
    animation: none;
  }

  .login-door-transition--startup,
  .login-door-transition--success {
    /* Success retains the cabinet transition after login; startup uses content reveal only. */
  }

  .login-door-transition--success .login-door-panel--left {
    animation: login-door-open-left 750ms both cubic-bezier(.45, 0, .15, 1);
  }

  .login-door-transition--success .login-door-panel--right {
    animation: login-door-open-right 750ms both cubic-bezier(.45, 0, .15, 1);
  }

  .login-door-transition--success {
    animation: login-transition-dismiss 350ms 850ms forwards ease-in-out;
  }

  .login-door-transition--startup .login-door-panel--left {
    animation: login-door-open-left 3375ms 225ms both cubic-bezier(.45, 0, .15, 1);
  }

  .login-door-transition--startup .login-door-panel--right {
    animation: login-door-open-right 3375ms 225ms both cubic-bezier(.45, 0, .15, 1);
  }

  .login-door-transition--startup {
    animation: login-transition-dismiss 750ms 3900ms forwards ease-in-out;
  }

  .login-door-transition--submit {
    display: none;
  }

  .login-door-transition--submit.is-active {
    display: block;
  }

  .login-door-transition--submit.is-active .login-door-panel--left {
    animation: login-door-open-left 1500ms both cubic-bezier(.4, 0, .2, 1);
  }

  .login-door-transition--submit.is-active .login-door-panel--right {
    animation: login-door-open-right 1500ms both cubic-bezier(.4, 0, .2, 1);
  }

  .login-door-transition--submit.is-active .login-door-interior-brand {
    animation-duration: 300ms;
    animation-delay: 0ms;
  }

  .login-door-transition--submit.is-active .login-cabinet {
    animation-duration: 300ms;
    animation-delay: 0ms;
  }

  .login-door-transition--submit.is-active .cabinet-compartment .object {
    animation-duration: 200ms;
    animation-delay: 0ms;
  }

  .login-door-transition--submit.is-active {
    animation: none;
  }

  .login-door-transition--logout.is-active {
    display: block;
  }

  .login-door-transition--logout.is-active .login-door-panel--left {
    animation: login-door-close-left 1350ms both cubic-bezier(.4, 0, .2, 1);
  }

  .login-door-transition--logout.is-active .login-door-panel--right {
    animation: login-door-close-right 1350ms both cubic-bezier(.4, 0, .2, 1);
  }

  .login-door-transition--logout.is-active .login-door-interior-brand {
    animation-duration: 1350ms;
    animation-delay: 0ms;
  }

  .login-door-transition--logout.is-active .login-cabinet {
    animation-duration: 240ms;
    animation-delay: 0ms;
  }

  .login-door-transition--logout.is-active .cabinet-compartment .object {
    animation-duration: 200ms;
    animation-delay: 0ms;
  }

  .login-door-transition--logout.is-active {
    animation: none;
  }

  .login-door-transition--logout.is-active .login-door-interior {
    animation: none;
  }

  .login-door-interior {
    position: absolute;
    inset: 0;
    overflow: hidden;
    background:
      radial-gradient(ellipse at 50% 40%, rgb(0 230 150 / 20%), transparent 55%),
      linear-gradient(145deg, #087e5d, #005b48 55%, #003b37);
  }

  .login-door-interior::before {
    content: "";
    position: absolute;
    inset: 0;
    background-image:
      linear-gradient(rgb(255 255 255 / 3%) 1px, transparent 1px),
      linear-gradient(90deg, rgb(255 255 255 / 3%) 1px, transparent 1px);
    background-size: 55px 55px;
  }

  .login-door-light {
    position: absolute;
    top: 15%;
    left: 50%;
    width: 65%;
    height: 65%;
    border-radius: 50%;
    background: rgb(0 255 170 / 20%);
    filter: blur(110px);
    transform: translateX(-50%);
    animation: cabinet-light 2.25s infinite ease-in-out;
  }

  .login-door-interior-brand {
    position: absolute;
    z-index: 4;
    top: 6%;
    left: 50%;
    display: flex;
    align-items: center;
    gap: 15px;
    color: #fff;
    font-size: clamp(1.8rem, 4vw, 2.7rem);
    font-weight: 850;
    letter-spacing: -2px;
    text-shadow: 0 5px 25px rgb(0 0 0 / 25%);
    transform: translateX(-50%);
    animation: brand-reveal 525ms 262ms both ease-out;
  }

  .login-door-interior-mark {
    display: grid;
    width: 55px;
    height: 55px;
    place-items: center;
    border: 1px solid rgb(255 255 255 / 25%);
    border-radius: 15px;
    background: rgb(255 255 255 / 9%);
    box-shadow: 0 0 25px rgb(0 255 170 / 18%);
  }

  .login-door-interior-mark img {
    width: 58%;
    height: 58%;
    object-fit: contain;
    filter: brightness(0) invert(1);
  }

  .login-cabinet {
    position: absolute;
    z-index: 3;
    top: 17%;
    left: 50%;
    width: min(700px, 76vw);
    height: 73%;
    transform: translateX(-50%);
    animation: cabinet-reveal 525ms 150ms both ease-out;
  }

  .cabinet-frame {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 12px solid #829e8a;
    border-bottom-width: 17px;
    border-radius: 7px 7px 3px 3px;
    background: #174c39;
    box-shadow:
      0 25px 60px rgb(0 0 0 / 40%),
      inset 0 0 25px rgb(0 0 0 / 45%),
      0 0 30px rgb(0 255 170 / 12%);
  }

  .cabinet-back {
    position: absolute;
    inset: 0;
    background:
      radial-gradient(ellipse at center, rgb(0 255 170 / 10%), transparent 70%),
      linear-gradient(135deg, #174c3b, #063b30);
  }

  .cabinet-side {
    position: absolute;
    z-index: 5;
    top: 0;
    bottom: 0;
    width: 12px;
    background: linear-gradient(90deg, #456e53, #b5cbb8, #547d62);
  }

  .cabinet-side--left {
    left: 0;
  }

  .cabinet-side--right {
    right: 0;
  }

  .cabinet-compartment {
    position: relative;
    z-index: 2;
    display: flex;
    flex: 1;
    align-items: flex-end;
    justify-content: space-around;
    gap: 8px;
    padding: 8px 17px 3px;
    background: linear-gradient(180deg, rgb(0 0 0 / 5%), transparent 70%);
  }

  .cabinet-compartment--top {
    flex: 1.05;
  }

  .cabinet-compartment--second {
    flex: 1.1;
  }

  .cabinet-compartment--third {
    flex: 1.05;
  }

  .cabinet-compartment--bottom {
    flex: 1;
  }

  .cabinet-shelf {
    position: relative;
    z-index: 6;
    height: 13px;
    flex-shrink: 0;
    border: 1px solid #c2d8c6;
    background: linear-gradient(180deg, #d2e3d1, #829f8b 55%, #456d57);
    box-shadow:
      0 6px 12px rgb(0 0 0 / 40%),
      inset 0 2px 3px rgb(255 255 255 / 65%);
  }

  .cabinet-base {
    position: relative;
    z-index: 7;
    height: 15px;
    flex-shrink: 0;
    background: linear-gradient(180deg, #b9cfbb, #587c62);
    box-shadow: 0 -4px 10px rgb(0 0 0 / 25%);
  }

  .cabinet-compartment .object {
    opacity: 0;
    animation: cabinet-item-reveal 262ms both cubic-bezier(.2, .7, .25, 1);
  }

  .cabinet-compartment .object:nth-child(1) {
    animation-delay: 300ms;
  }

  .cabinet-compartment .object:nth-child(2) {
    animation-delay: 330ms;
  }

  .cabinet-compartment .object:nth-child(3) {
    animation-delay: 360ms;
  }

  .cabinet-compartment .object:nth-child(4) {
    animation-delay: 390ms;
  }

  .cabinet-compartment .object:nth-child(5) {
    animation-delay: 420ms;
  }

  .cabinet-compartment .object:nth-child(6) {
    animation-delay: 450ms;
  }

  .cabinet-compartment .object:nth-child(7) {
    animation-delay: 480ms;
  }

  .object {
    position: relative;
    flex-shrink: 0;
  }

  .cardboard {
    border: 1px solid #426f43;
    background:
      linear-gradient(90deg, transparent 47%, rgb(20 70 35 / 35%) 48% 52%, transparent 53%),
      linear-gradient(145deg, #a0bd78, #557e43);
    box-shadow:
      inset 0 2px rgb(255 255 255 / 20%),
      0 4px 7px rgb(0 0 0 / 30%);
  }

  .cardboard::before {
    content: "";
    position: absolute;
    top: 0;
    left: 20%;
    width: 60%;
    height: 6px;
    background: #779c58;
    border-bottom: 1px solid #426b3d;
  }

  .cardboard--one {
    width: 22%;
    height: 55%;
    transform: rotate(-3deg);
  }

  .cardboard--two {
    width: 19%;
    height: 42%;
    margin-left: -15px;
    transform: rotate(4deg);
  }

  .cardboard--three {
    width: 21%;
    height: 62%;
    transform: rotate(3deg);
  }

  .large-cardboard {
    width: 27%;
    height: 76%;
    border: 1px solid #456c3d;
    background: linear-gradient(145deg, #a3bd7c, #628447);
    transform: rotate(-2deg);
    box-shadow: 0 5px 10px rgb(0 0 0 / 35%);
  }

  .large-cardboard::before {
    content: "";
    position: absolute;
    top: 0;
    left: 35%;
    width: 30%;
    height: 100%;
    background: rgb(35 80 35 / 18%);
  }

  .book {
    width: 11%;
    border-left: 4px solid rgb(255 255 255 / 20%);
    border-radius: 2px 3px 2px 2px;
    box-shadow: 2px 3px 5px rgb(0 0 0 / 35%);
  }

  .book--one {
    height: 67%;
    background: #25895b;
    transform: rotate(-5deg);
  }

  .book--two {
    height: 58%;
    margin-left: -12px;
    background: #9ab76a;
    transform: rotate(3deg);
  }

  .book--three {
    height: 73%;
    margin-left: -12px;
    background: #087d50;
    transform: rotate(-2deg);
  }

  .book--four {
    height: 65%;
    background: #568b43;
    transform: rotate(5deg);
  }

  .book--five {
    height: 54%;
    margin-left: -12px;
    background: #31966c;
    transform: rotate(-4deg);
  }

  .toolbox {
    width: 25%;
    height: 48%;
    border: 2px solid #426c4e;
    border-radius: 5px;
    background: linear-gradient(145deg, #729c70, #285a40);
    box-shadow:
      inset 0 2px rgb(255 255 255 / 20%),
      0 5px 9px rgb(0 0 0 / 35%);
    transform: rotate(3deg);
  }

  .toolbox-handle {
    position: absolute;
    top: -9px;
    left: 32%;
    width: 36%;
    height: 10px;
    border: 3px solid #8db994;
    border-bottom: none;
    border-radius: 5px 5px 0 0;
  }

  .toolbox-lock {
    position: absolute;
    bottom: 8px;
    left: 45%;
    width: 10%;
    height: 6px;
    border-radius: 2px;
    background: #b5d1ad;
  }

  .toolbox--large {
    width: 31%;
    height: 60%;
    transform: rotate(-3deg);
  }

  .small-toolbox {
    width: 20%;
    height: 38%;
    border: 2px solid #4b7652;
    border-radius: 4px;
    background: linear-gradient(145deg, #8db67a, #315f43);
    transform: rotate(-4deg);
  }

  .small-toolbox span {
    position: absolute;
    top: -7px;
    left: 30%;
    width: 40%;
    height: 8px;
    border: 2px solid #9cbea0;
    border-bottom: none;
    border-radius: 5px 5px 0 0;
  }

  .small-box {
    width: 15%;
    height: 36%;
    border: 1px solid #60834b;
    background: linear-gradient(145deg, #a6c47c, #628b4e);
    transform: rotate(5deg);
  }

  .monitor {
    width: 31%;
    height: 83%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-start;
    transform: rotate(-2deg);
  }

  .monitor-screen {
    width: 100%;
    height: 78%;
    border: 5px solid #35634b;
    border-radius: 4px;
    background:
      linear-gradient(145deg, rgb(0 255 160 / 20%), transparent),
      #164d37;
    box-shadow:
      inset 0 0 12px rgb(0 0 0 / 65%),
      0 4px 7px rgb(0 0 0 / 35%);
  }

  .monitor-stand {
    width: 30%;
    height: 8px;
    background: #628a66;
  }

  .monitor-stand::after {
    content: "";
    display: block;
    width: 180%;
    height: 5px;
    margin-left: -40%;
    background: #92b394;
  }

  .keyboard {
    width: 37%;
    height: 15%;
    margin-bottom: 4px;
    border: 2px solid #416e4e;
    border-radius: 4px;
    background: repeating-linear-gradient(90deg, #92b98a 0 5px, #386a49 6px 8px);
    box-shadow: 0 4px 6px rgb(0 0 0 / 30%);
    transform: rotate(7deg);
  }

  .mouse {
    width: 9%;
    height: 21%;
    border: 1px solid #8dbb8e;
    border-radius: 48% 48% 42% 42%;
    background: linear-gradient(90deg, #28583c, #9bbd8d, #356a45);
    transform: rotate(22deg);
  }

  .mouse::after {
    content: "";
    position: absolute;
    top: 0;
    left: 48%;
    width: 1px;
    height: 32%;
    background: #d0e8c7;
  }

  .router {
    width: 28%;
    height: 33%;
    border: 2px solid #416e4c;
    border-radius: 5px;
    background: linear-gradient(145deg, #7da77c, #285b3d);
    box-shadow: 0 4px 7px rgb(0 0 0 / 35%);
    transform: rotate(-5deg);
  }

  .router-antenna {
    position: absolute;
    top: -35%;
    width: 3px;
    height: 45%;
    background: #b4d2b2;
    transform-origin: bottom;
  }

  .router-antenna:nth-of-type(4) {
    left: 15%;
    transform: rotate(-12deg);
  }

  .router-antenna:nth-of-type(5) {
    right: 15%;
    transform: rotate(12deg);
  }

  .router-light {
    position: relative;
    display: inline-block;
    width: 4px;
    height: 4px;
    margin: 8px 1px;
    border-radius: 50%;
    background: #00e5a2;
    box-shadow: 0 0 5px #00e5a2;
  }

  .cable {
    width: 15%;
    height: 36%;
    border: 6px solid #37794d;
    border-radius: 50%;
    box-shadow:
      inset 0 0 0 2px #91b77b,
      0 4px 6px rgb(0 0 0 / 35%);
  }

  .cable--one {
    width: 18%;
    height: 40%;
    transform: rotate(25deg);
  }

  .cable--two {
    width: 17%;
    height: 38%;
    border-color: #9dbd6f;
    transform: rotate(-15deg);
  }

  .cable--three {
    width: 20%;
    height: 42%;
    border-color: #6eaa76;
    transform: rotate(12deg);
  }

  .cpu {
    width: 26%;
    height: 85%;
    border: 3px solid #4c7956;
    border-radius: 4px;
    background: linear-gradient(100deg, #28553b, #87a986, #315a40);
    box-shadow: 0 5px 10px rgb(0 0 0 / 35%);
    transform: rotate(2deg);
  }

  .cpu-front {
    position: absolute;
    top: 8%;
    right: 10%;
    width: 18%;
    height: 75%;
    border-radius: 3px;
    background: #16442e;
  }

  .cpu-button {
    position: absolute;
    top: 17%;
    right: 14%;
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #00e5a2;
    box-shadow: 0 0 6px #00e5a2;
  }

  .cpu-port {
    position: absolute;
    top: 31%;
    right: 13%;
    width: 8px;
    height: 3px;
    background: #a9c9a7;
  }

  .plastic-container {
    width: 22%;
    height: 48%;
    border: 2px solid rgb(145 200 145 / 75%);
    border-radius: 3px 3px 8px 8px;
    background: linear-gradient(135deg, rgb(143 201 143 / 65%), rgb(48 119 74 / 85%));
    box-shadow: inset 0 0 8px rgb(255 255 255 / 20%);
    transform: rotate(4deg);
  }

  .plastic-container span {
    position: absolute;
    top: -5px;
    left: -3px;
    width: calc(100% + 6px);
    height: 7px;
    background: #a8d3a3;
    border-radius: 2px;
  }

  .small-device {
    width: 19%;
    height: 27%;
    border: 2px solid #5d875d;
    border-radius: 4px;
    background: linear-gradient(145deg, #8fb58b, #315d3e);
    transform: rotate(-8deg);
  }

  .storage-container {
    width: 23%;
    height: 59%;
    border: 2px solid #829e7b;
    border-radius: 5px;
    background: linear-gradient(145deg, #a9c6a0, #577c54);
    transform: rotate(3deg);
  }

  .storage-container span {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 8px;
    background: #c0dfb7;
  }

  .stacked-box {
    width: 18%;
    height: 46%;
    border: 1px solid #718f55;
    background: linear-gradient(145deg, #a6c47c, #648c4e);
    transform: rotate(-5deg);
  }

  .stacked-box::after {
    content: "";
    position: absolute;
    top: 0;
    left: 30%;
    width: 40%;
    height: 100%;
    background: rgb(78 100 50 / 15%);
  }

  .cabinet-floor {
    position: absolute;
    right: 0;
    bottom: 0;
    left: 0;
    height: 8%;
    border-top: 2px solid rgb(0 255 170 / 30%);
    background: linear-gradient(180deg, rgb(0 255 170 / 7%), rgb(0 24 48 / 30%));
  }

  .login-door-panel {
    position: absolute;
    z-index: 5;
    top: 0;
    bottom: 0;
    width: 50.5%;
    border: 1px solid rgb(255 255 255 / 16%);
    background:
      repeating-linear-gradient(90deg, transparent 0 35px, rgb(255 255 255 / 2%) 36px 37px),
      linear-gradient(90deg, #006b4d, #07875d 18%, #087b56 50%, #00573f);
    box-shadow:
      inset 0 0 50px rgb(0 24 48 / 20%),
      0 0 35px rgb(0 24 48 / 15%);
    backface-visibility: hidden;
    transform-style: preserve-3d;
    will-change: transform;
  }

  .login-door-panel::before {
    content: "";
    position: absolute;
    inset: 3%;
    border: 2px solid rgb(255 255 255 / 15%);
    border-radius: 10px;
  }

  .login-door-panel::after {
    content: "";
    position: absolute;
    inset: 5%;
    border: 1px solid rgb(255 255 255 / 9%);
    border-radius: 6px;
  }

  .login-door-panel--left {
    left: 0;
    border-radius: 0 12px 12px 0;
    transform-origin: left center;
    animation: login-door-open-left 3375ms both cubic-bezier(.45, 0, .15, 1);
  }

  .login-door-panel--right {
    right: 0;
    border-radius: 12px 0 0 12px;
    transform-origin: right center;
    animation: login-door-open-right 3375ms both cubic-bezier(.45, 0, .15, 1);
  }

  .login-door-panel-inset {
    position: absolute;
    z-index: 2;
    inset: 9% 8%;
    border: 1px solid rgb(255 255 255 / 12%);
    border-radius: 8px;
  }

  .login-door-handle {
    position: absolute;
    z-index: 4;
    top: 50%;
    width: 10px;
    height: clamp(4rem, 12vh, 7rem);
    border: 1px solid rgb(255 255 255 / 65%);
    border-radius: 999px;
    background: linear-gradient(90deg, #70b8a8, #fff 45%, #a3d8c9);
    box-shadow: 0 4px 16px rgb(0 24 48 / 35%);
    transform: translateY(-50%);
  }

  .login-door-panel--left .login-door-handle {
    right: 1.3rem;
  }

  .login-door-panel--right .login-door-handle {
    left: 1.3rem;
  }

  .login-door-hinge {
    position: absolute;
    z-index: 4;
    width: 9px;
    height: 55px;
    border: 1px solid rgb(255 255 255 / 25%);
    border-radius: 4px;
    background: linear-gradient(90deg, #526c5c, #d4e9dc, #587e68);
  }

  .login-door-hinge--top {
    top: 12%;
  }

  .login-door-hinge--bottom {
    bottom: 12%;
  }

  .login-page--revealing {
    opacity: 0;
    animation: login-content-arrive 525ms 3.86s both cubic-bezier(.2, .7, .2, 1);
  }

  @media (max-width: 768px) {
    .login-door-interior-brand {
      top: 5%;
      font-size: 1.7rem;
    }

    .login-door-interior-mark {
      width: 43px;
      height: 43px;
    }

    .login-cabinet {
      top: 19%;
      width: 90vw;
      height: 68%;
    }

    .cabinet-frame {
      border-width: 7px;
      border-bottom-width: 12px;
    }

    .cabinet-compartment {
      gap: 4px;
      padding-right: 8px;
      padding-left: 8px;
    }

    .cabinet-shelf {
      height: 9px;
    }

    .cabinet-side {
      width: 7px;
    }
  }

  @media (prefers-reduced-motion: reduce) {

    .login-door-transition,
    .login-door-panel,
    .login-door-interior-brand,
    .login-cabinet,
    .cabinet-compartment .object {
      animation: none !important;
    }

    .login-door-transition {
      display: none;
    }

    .cabinet-compartment .object {
      opacity: 1;
      translate: none;
      scale: 1;
      filter: none;
    }

    .login-page--revealing {
      opacity: 1;
      animation: none;
    }
  }
</style>

@if ($variant === 'logout')
  <script>
    (() => {
      const transition = document.querySelector('.login-door-transition--logout');
      if (!transition) return;

      const submitAfterClosing = (form) => {
        if (transition.dataset.submitting === 'true') return;
        transition.dataset.submitting = 'true';
        transition.classList.add('is-active');
        transition.setAttribute('aria-hidden', 'false');

        const leftDoor = transition.querySelector('.login-door-panel--left');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const logoutRequest = fetch(form.action, {
          method: form.method || 'POST',
          body: new FormData(form),
          redirect: 'follow',
          headers: {
            Accept: 'text/html',
            'X-Requested-With': 'XMLHttpRequest',
          },
          credentials: 'same-origin',
        }).then(async (response) => {
          const responseUrl = new URL(response.url, window.location.href);
          const contentType = response.headers.get('content-type') || '';
          if (!response.ok || !response.redirected || responseUrl.origin !== window.location.origin
            || !contentType.includes('text/html')) {
            throw new Error('Logout AJAX request did not return the login page.');
          }

          return { html: await response.text(), url: responseUrl.href };
        });

        const showLoginPage = async () => {
          const loginPage = await logoutRequest;
          window.history.replaceState(window.history.state, '', loginPage.url);
          document.open();
          document.write(loginPage.html);
          document.close();
        };

        if (reducedMotion) {
          showLoginPage().catch(() => form.submit());
          return;
        }

        let navigationStarted = false;
        const navigateAfterClosing = () => {
          if (navigationStarted) return;
          navigationStarted = true;
          transition.removeAttribute('data-submitting');
          showLoginPage().catch((error) => {
            console.error('Logout AJAX request failed; submitting the logout form normally.', error);
            form.submit();
          });
        };

        leftDoor?.addEventListener('animationend', (event) => {
          if (event.animationName === 'login-door-close-left') navigateAfterClosing();
        }, { once: true });
        window.setTimeout(navigateAfterClosing, 1400);
      };

      window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        transition.classList.remove('is-active');
        transition.setAttribute('aria-hidden', 'true');
        transition.removeAttribute('data-submitting');
      });

      document.addEventListener('submit', (event) => {
        const form = event.target.closest('[data-logout-form]');
        if (!form) return;
        event.preventDefault();
        submitAfterClosing(form);
      });
    })();
  </script>
@endif
