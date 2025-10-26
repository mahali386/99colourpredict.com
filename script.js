// Festival Countdown Script
class FestivalCountdown {
    constructor(targetDate) {
        this.targetDate = new Date(targetDate).getTime();
        this.elements = {
            days: document.getElementById('days'),
            hours: document.getElementById('hours'),
            minutes: document.getElementById('minutes'),
            seconds: document.getElementById('seconds'),
            message: document.getElementById('eventMessage')
        };
        
        this.messages = {
            countdown: "Get ready for the most amazing festival experience! 🎪",
            lastDay: "🔥 FINAL DAY! The festival starts tomorrow! 🔥",
            lastHour: "⚡ LAST HOUR! Festival starts very soon! ⚡",
            happening: "🎉 THE FESTIVAL IS HAPPENING NOW! 🎉",
            ended: "Thank you for joining our amazing festival! 🙏"
        };
        
        this.init();
    }
    
    init() {
        this.updateCountdown();
        this.intervalId = setInterval(() => this.updateCountdown(), 1000);
        
        // Add some visual enhancements
        this.addRandomSparkles();
        setInterval(() => this.addRandomSparkles(), 3000);
    }
    
    updateCountdown() {
        const now = new Date().getTime();
        const distance = this.targetDate - now;
        
        if (distance > 0) {
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            this.updateDisplay(days, hours, minutes, seconds);
            this.updateMessage(days, hours, minutes);
            
        } else {
            // Event has started or ended
            this.handleEventTime(distance);
        }
    }
    
    updateDisplay(days, hours, minutes, seconds) {
        this.elements.days.textContent = this.padZero(days);
        this.elements.hours.textContent = this.padZero(hours);
        this.elements.minutes.textContent = this.padZero(minutes);
        this.elements.seconds.textContent = this.padZero(seconds);
        
        // Add animation class when values change
        this.animateChange(this.elements.seconds);
        if (seconds === 0) this.animateChange(this.elements.minutes);
        if (minutes === 0 && seconds === 0) this.animateChange(this.elements.hours);
        if (hours === 0 && minutes === 0 && seconds === 0) this.animateChange(this.elements.days);
    }
    
    updateMessage(days, hours, minutes) {
        let message = this.messages.countdown;
        
        if (days === 0 && hours <= 1) {
            message = this.messages.lastHour;
        } else if (days <= 1) {
            message = this.messages.lastDay;
        }
        
        if (this.elements.message.textContent !== message) {
            this.elements.message.style.opacity = '0';
            setTimeout(() => {
                this.elements.message.textContent = message;
                this.elements.message.style.opacity = '1';
            }, 300);
        }
    }
    
    handleEventTime(distance) {
        const eventDuration = 3 * 24 * 60 * 60 * 1000; // 3 days in milliseconds
        
        if (Math.abs(distance) <= eventDuration) {
            // Event is happening now
            this.elements.message.textContent = this.messages.happening;
            this.displayEventAnimation();
        } else {
            // Event has ended
            this.elements.message.textContent = this.messages.ended;
            this.displayEndedState();
        }
        
        clearInterval(this.intervalId);
    }
    
    displayEventAnimation() {
        this.elements.days.textContent = "🎪";
        this.elements.hours.textContent = "🎵";
        this.elements.minutes.textContent = "🎸";
        this.elements.seconds.textContent = "🎤";
        
        document.querySelectorAll('.time-label').forEach(label => {
            label.textContent = "NOW!";
        });
        
        // Add celebration effect
        this.createConfetti();
    }
    
    displayEndedState() {
        this.elements.days.textContent = "00";
        this.elements.hours.textContent = "00";
        this.elements.minutes.textContent = "00";
        this.elements.seconds.textContent = "00";
        
        document.querySelectorAll('.time-label').forEach(label => {
            label.textContent = "ENDED";
        });
    }
    
    padZero(num) {
        return num < 10 ? '0' + num : num;
    }
    
    animateChange(element) {
        element.style.transform = 'scale(1.1)';
        element.style.color = '#FFD700';
        
        setTimeout(() => {
            element.style.transform = 'scale(1)';
            element.style.color = 'white';
        }, 200);
    }
    
    addRandomSparkles() {
        const sparkle = document.createElement('div');
        sparkle.className = 'sparkle';
        sparkle.style.cssText = `
            position: absolute;
            width: 6px;
            height: 6px;
            background: linear-gradient(45deg, #FFD700, #FFA500);
            border-radius: 50%;
            pointer-events: none;
            z-index: 1000;
            animation: sparkleAnimation 2s linear forwards;
            left: ${Math.random() * 100}%;
            top: ${Math.random() * 100}%;
        `;
        
        document.body.appendChild(sparkle);
        
        setTimeout(() => {
            sparkle.remove();
        }, 2000);
    }
    
    createConfetti() {
        const colors = ['#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7', '#DDA0DD'];
        
        for (let i = 0; i < 50; i++) {
            setTimeout(() => {
                const confetti = document.createElement('div');
                confetti.style.cssText = `
                    position: fixed;
                    width: 10px;
                    height: 10px;
                    background: ${colors[Math.floor(Math.random() * colors.length)]};
                    left: ${Math.random() * 100}%;
                    top: -10px;
                    z-index: 1000;
                    border-radius: ${Math.random() > 0.5 ? '50%' : '0'};
                    animation: confettifall 3s linear forwards;
                    transform: rotate(${Math.random() * 360}deg);
                `;
                
                document.body.appendChild(confetti);
                
                setTimeout(() => {
                    confetti.remove();
                }, 3000);
            }, i * 100);
        }
    }
}

// Add CSS animations for sparkles and confetti
const style = document.createElement('style');
style.textContent = `
    @keyframes sparkleAnimation {
        0% {
            opacity: 0;
            transform: scale(0) rotate(0deg);
        }
        50% {
            opacity: 1;
            transform: scale(1) rotate(180deg);
        }
        100% {
            opacity: 0;
            transform: scale(0) rotate(360deg);
        }
    }
    
    @keyframes confettifall {
        0% {
            transform: translateY(-100vh) rotate(0deg);
            opacity: 1;
        }
        100% {
            transform: translateY(100vh) rotate(720deg);
            opacity: 0;
        }
    }
    
    .event-message {
        transition: opacity 0.3s ease;
    }
    
    .time-value {
        transition: all 0.2s ease;
    }
`;
document.head.appendChild(style);

// Initialize the countdown when the page loads
document.addEventListener('DOMContentLoaded', function() {
    // Set your festival date here (YYYY, MM-1, DD, HH, MM, SS)
    // Note: Month is 0-indexed, so August = 7
    const festivalDate = new Date(2025, 7, 15, 18, 0, 0); // August 15, 2025, 6:00 PM
    
    new FestivalCountdown(festivalDate);
    
    // Add some interactive effects
    document.querySelectorAll('.time-unit').forEach(unit => {
        unit.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.05)';
        });
        
        unit.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    
    // Add click effect to festival title
    document.querySelector('.festival-title').addEventListener('click', function() {
        this.style.animation = 'none';
        setTimeout(() => {
            this.style.animation = 'glow 2s ease-in-out infinite alternate';
        }, 10);
        
        // Create a burst of sparkles
        for (let i = 0; i < 10; i++) {
            setTimeout(() => {
                const sparkle = document.createElement('div');
                sparkle.className = 'sparkle';
                sparkle.style.cssText = `
                    position: absolute;
                    width: 8px;
                    height: 8px;
                    background: linear-gradient(45deg, #FFD700, #FFA500);
                    border-radius: 50%;
                    pointer-events: none;
                    z-index: 1000;
                    animation: sparkleAnimation 1.5s linear forwards;
                    left: 50%;
                    top: 20%;
                    transform: translate(-50%, -50%);
                `;
                
                document.body.appendChild(sparkle);
                
                setTimeout(() => {
                    sparkle.remove();
                }, 1500);
            }, i * 50);
        }
    });
    
    console.log('🎪 Festival Countdown initialized! 🎪');
    console.log('Festival Date:', festivalDate.toLocaleString());
});
