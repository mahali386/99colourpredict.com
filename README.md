# Festival Countdown Animation 🎪

A beautiful, interactive countdown timer for festivals and events with stunning animations and visual effects.

## Features

### 🎨 Visual Design
- **Gradient Background**: Beautiful purple-blue gradient with floating particles
- **Glass Morphism**: Modern frosted glass effect for countdown boxes
- **Responsive Design**: Works perfectly on desktop, tablet, and mobile devices
- **Festival Theme**: Music-themed icons and festive colors

### ⏰ Countdown Functionality
- **Real-time Countdown**: Live countdown to your festival date
- **Dynamic Messages**: Context-aware messages based on time remaining
- **Smart Display**: Shows days, hours, minutes, and seconds
- **Event States**: Different displays for countdown, live event, and post-event

### ✨ Animations & Effects
- **Floating Particles**: Animated background particles
- **Pulsing Numbers**: Countdown digits with pulse animation
- **Glowing Title**: Festival title with glow effect
- **Bouncing Icons**: Musical instrument icons with bounce animation
- **Interactive Sparkles**: Click effects and random sparkles
- **Confetti Celebration**: Confetti animation when event starts
- **Hover Effects**: Interactive elements respond to mouse hover

## Files Structure

```
festival-countdown/
├── index.html      # Main HTML structure
├── style.css       # All styling and CSS animations
├── script.js       # JavaScript countdown logic and interactions
└── README.md       # Project documentation
```

## How to Use

1. **Set Your Event Date**: 
   - Open `script.js`
   - Find line with `new Date(2025, 7, 15, 18, 0, 0)`
   - Change the date to your festival date
   - Note: Month is 0-indexed (January = 0, December = 11)

2. **Customize Event Details**:
   - Edit the festival name in `index.html`
   - Update the event date display
   - Modify messages in `script.js`

3. **Open in Browser**:
   - Simply open `index.html` in any modern web browser
   - No server required - it's a static HTML page

## Customization Options

### Change Festival Theme
- Update the title and icons in `index.html`
- Modify the gradient colors in `style.css`
- Add your own background image or patterns

### Adjust Animations
- Modify animation durations in `style.css`
- Change particle count and behavior
- Customize sparkle and confetti effects

### Responsive Breakpoints
- Mobile: < 480px
- Tablet: < 768px
- Desktop: > 768px

## Browser Compatibility

- ✅ Chrome (recommended)
- ✅ Firefox
- ✅ Safari
- ✅ Edge
- ✅ Mobile browsers

## Technical Details

### CSS Features Used
- CSS Grid and Flexbox for layout
- CSS animations and keyframes
- Backdrop-filter for glass effects
- CSS custom properties for theming
- Media queries for responsiveness

### JavaScript Features
- ES6 Classes for organization
- setInterval for real-time updates
- DOM manipulation for dynamic content
- Event listeners for interactions
- Date/time calculations

## Performance Considerations

- Lightweight and optimized animations
- Efficient DOM updates
- Minimal JavaScript footprint
- No external dependencies
- GPU-accelerated CSS animations

## License

This project is open source and available under the MIT License.
