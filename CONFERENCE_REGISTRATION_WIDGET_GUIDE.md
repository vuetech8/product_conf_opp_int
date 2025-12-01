# Conference Registration Widget Block

## Overview

The **Conference Registration Widget** is a smart, context-aware block that provides an optimal user experience for conference registration. It automatically adapts its content and call-to-action buttons based on:

1. **User Authentication Status** (Anonymous vs Logged In)
2. **User Registration Status** (Has Registered vs Not Registered)
3. **Conference Registration Status** (Open vs Closed)
4. **Conference Status** (Active, Completed, Cancelled, etc.)

---

## Features

### 🎯 Smart Context Detection
- Automatically detects the current conference from the page context
- Checks if the user is authenticated
- Verifies if the user has already registered for the conference
- Displays appropriate actions based on these conditions

### 🎨 Beautiful Design
- Gradient background with professional styling
- Responsive design that works on all devices
- Smooth animations and hover effects
- High contrast for accessibility
- Different visual themes for different states

### 📱 Four Display States

#### 1. **Anonymous User State**
Displayed when user is not logged in:
- Eye-catching call-to-action
- "Create Account" button (primary)
- "Login" button (secondary)
- Helpful message explaining the benefits

#### 2. **Registered User State**
Displayed when user is logged in AND already registered:
- Personalized welcome message with user's name
- Success indicator (green theme)
- "Go to My Dashboard" button
- "View Conference Details" button
- "You are registered" badge

#### 3. **Authenticated But Not Registered State**
Displayed when user is logged in but hasn't registered yet:
- Personalized greeting
- Prominent "Register Now" button with pulse animation
- "My Dashboard" link
- "Registration Open" badge

#### 4. **Registration Closed State**
Displayed when registration is closed or conference is completed:
- Informative message about status
- Gray theme to indicate unavailability
- Links to dashboard and browse other conferences
- "Registration Closed" badge

---

## Installation & Setup

### Step 1: Clear Cache
After deploying the new block files, clear Drupal cache:

```bash
cd /Users/avt/Projects/Drupal/IIST/iist_conference
lando drush cr
```

### Step 2: Enable Layout Builder for Conference Content Type

1. Navigate to: **Structure → Content Types → Conference → Manage Display**
2. Click on the **Full Content** view mode
3. Check **"Use Layout Builder"** checkbox
4. Check **"Allow each content item to have its layout customized"**
5. Click **Save**

### Step 3: Add the Widget to a Conference Page

#### Method 1: Using Layout Builder (Recommended)

1. **Navigate to any Conference node** (e.g., `/node/[conference-id]`)
2. Click the **"Layout"** tab at the top
3. Click **"Add block"** in the desired region (usually main content area)
4. In the block selection dialog, search for **"Conference Registration Widget"**
5. Click on the block to add it
6. Configure the block settings if needed:
   - Set a custom label (optional)
   - Configure display settings
7. Click **"Add block"**
8. Click **"Save layout"**

#### Method 2: Using Default Layout (for all conferences)

1. Go to: **Structure → Content Types → Conference → Manage Display**
2. Click on **"Manage layout"** for the Full Content view mode
3. Add the **Conference Registration Widget** block to the desired region
4. Save the layout
5. All conference pages will now display the widget

---

## Block Placement Recommendations

### Best Placement Options:

#### 1. **Hero/Banner Section** (Highly Recommended)
- Place immediately below the conference title/banner
- Most visible position for conversion
- First thing users see after reading conference title

#### 2. **Sidebar Widget**
- Sticky sidebar that follows as users scroll
- Always visible while browsing conference details
- Good for long conference pages

#### 3. **Call-to-Action Section**
- Dedicated section in the middle of the page
- After conference description
- Before or after speakers/schedule section

#### 4. **Footer Section**
- Bottom of the conference details
- After all information is presented
- Good for users who read everything first

---

## Customization

### Styling Customization

The widget uses the file: `/web/modules/custom/avt_conference/css/conference-registration-widget.css`

You can customize:
- **Colors**: Modify the gradient backgrounds
- **Button styles**: Change border-radius, padding, colors
- **Animations**: Adjust animation speeds and effects
- **Typography**: Font sizes, weights, line heights
- **Spacing**: Margins and padding

Example color customization:
```css
/* Change the gradient for anonymous users */
.conference-registration-widget .widget-card {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  /* Change to your brand colors */
  background: linear-gradient(135deg, #YOUR_COLOR1 0%, #YOUR_COLOR2 100%);
}
```

### Text Customization

Edit the template: `/web/modules/custom/avt_conference/templates/conference-registration-widget.html.twig`

You can customize:
- Button text
- Descriptions
- Welcome messages
- Badge labels

---

## User Journey Examples

### Journey 1: New User Registration

1. **User lands on conference page** → Sees widget with "Create Account" and "Login" buttons
2. **User clicks "Create Account"** → Taken to registration page
3. **After registration & login** → Returns to conference page
4. **Widget now shows** → "Hi [Name]! Register Now" button
5. **User clicks "Register Now"** → Taken to conference registration form
6. **After completing registration** → Returns to conference page
7. **Widget now shows** → "Welcome Back, [Name]!" with dashboard link

### Journey 2: Existing User Registration

1. **Logged-in user visits conference page** → Sees "Hi [Name]! Register Now" button
2. **User clicks "Register Now"** → Goes to registration form
3. **After registration** → Widget shows success state with dashboard link

### Journey 3: Returning Registered User

1. **Registered user visits conference page** → Immediately sees personalized welcome
2. **Widget displays** → "Welcome Back, [Name]!" with green success theme
3. **User can click** → "Go to My Dashboard" to manage their registration

---

## Technical Details

### Block Plugin Information

- **Plugin ID**: `conference_registration_widget`
- **Category**: Conference
- **Class**: `Drupal\avt_conference\Plugin\Block\ConferenceRegistrationWidgetBlock`
- **Template**: `conference-registration-widget.html.twig`
- **Library**: `avt_conference/conference-registration-widget`

### Dependencies

The block uses:
- **ConferenceService**: To fetch conference details and user registrations
- **Current User Service**: To check authentication status
- **Route Match Service**: To get the current conference node
- **Bootstrap Icons**: For visual icons (included in your theme)

### Cache Configuration

The block is properly cached with:
- **Cache contexts**: `user` and `url.path`
- **Cache tags**: Conference node ID and user ID
- Automatically invalidates when:
  - User logs in/out
  - User registers for the conference
  - Conference details change

---

## Troubleshooting

### Issue: Block doesn't appear in Layout Builder

**Solution:**
1. Clear cache: `lando drush cr`
2. Make sure avt_conference module is enabled
3. Verify Layout Builder is enabled for Conference content type

### Issue: Widget shows wrong state

**Solution:**
1. Clear cache
2. Check if conference has registration form assigned
3. Verify user's registration status in dashboard

### Issue: Styling doesn't look right

**Solution:**
1. Make sure the library is properly attached
2. Check if Bootstrap Icons are available
3. Clear browser cache
4. Verify CSS file exists at: `css/conference-registration-widget.css`

### Issue: "This block should be placed on a Conference page"

**Solution:**
- This block only works on Conference content type pages
- Make sure you're viewing a node of type "conference"
- Don't place it in global regions like header/footer

---

## Best Practices

### ✅ Do's

- **Place prominently** on the conference page for maximum visibility
- **Use in combination** with conference description and details
- **Test with different user states** (logged in, logged out, registered)
- **Keep the widget** near other call-to-action elements
- **Use consistent placement** across all conference pages

### ❌ Don'ts

- **Don't hide** the widget in collapsed sections
- **Don't place multiple instances** on the same page
- **Don't customize text** to contradict the actual functionality
- **Don't disable caching** unless absolutely necessary
- **Don't place on non-conference pages** (it won't work properly)

---

## Future Enhancement Ideas

Potential improvements for future versions:

1. **Email Notifications**: Send reminder emails to logged-in users who haven't registered
2. **Progress Indicator**: Show registration completion percentage
3. **Social Sharing**: Add buttons to share conference with colleagues
4. **Countdown Timer**: Show days remaining until registration closes
5. **Early Bird Indicator**: Highlight special pricing periods
6. **Capacity Warning**: Show "Limited spots available" when near capacity
7. **Multiple Registration Types**: Support for different registration categories
8. **Guest Registration**: Allow registering additional attendees
9. **Payment Integration**: Show payment status in the widget
10. **QR Code**: Generate QR code for registered users

---

## Support & Feedback

For questions, issues, or feature requests:
- Check the module README: `/web/modules/custom/avt_conference/README.md`
- Review Conference Guide: `/admin/conference/guide`
- Contact the development team

---

## Version History

### v1.0.0 (December 2025)
- Initial release
- Four smart display states
- Responsive design
- Bootstrap integration
- Full Layout Builder support
- Cache optimization
- Accessibility features

---

**Module**: avt_conference  
**Block Name**: Conference Registration Widget  
**Documentation Updated**: December 1, 2025
