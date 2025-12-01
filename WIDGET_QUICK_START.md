# Conference Registration Widget - Quick Start Guide

## 🚀 Quick Setup (3 Steps)

### 1. Cache Clear (Done ✅)
```bash
lando drush cr
```

### 2. Enable Layout Builder for Conference
- Go to: **Structure → Content Types → Conference → Manage Display**
- Check: **"Use Layout Builder"**
- Check: **"Allow each content item to have its layout customized"**
- Click: **Save**

### 3. Add Widget to Conference Page
- Visit any conference page: `/node/[conference-id]`
- Click: **"Layout"** tab
- Click: **"Add block"** in desired region
- Search: **"Conference Registration Widget"**
- Add and Save

---

## 📍 Recommended Placement

**Best Location:** Right below the conference title/banner (hero section)

**Alternative Locations:**
- Sticky sidebar
- Middle call-to-action section
- Footer section

---

## 🎨 What Users See

| User Type | Widget Display |
|-----------|----------------|
| **Anonymous** | Login + Register buttons |
| **Logged In (Not Registered)** | "Hi [Name]! Register Now" button |
| **Logged In (Registered)** | "Welcome Back, [Name]!" + Dashboard link |
| **Registration Closed** | Info message + Browse Conferences link |

---

## 🎯 Key Features

✅ **Automatic user detection**
✅ **Context-aware display**
✅ **Beautiful gradient design**
✅ **Fully responsive**
✅ **Bootstrap Icons integrated**
✅ **Smooth animations**
✅ **Proper caching**

---

## 📂 File Locations

```
Block Plugin:
/web/modules/custom/avt_conference/src/Plugin/Block/ConferenceRegistrationWidgetBlock.php

Template:
/web/modules/custom/avt_conference/templates/conference-registration-widget.html.twig

Styles:
/web/modules/custom/avt_conference/css/conference-registration-widget.css

Documentation:
/CONFERENCE_REGISTRATION_WIDGET_GUIDE.md
```

---

## 🔧 Troubleshooting

**Block not appearing?**
→ `lando drush cr` and refresh page

**Wrong state showing?**
→ Clear cache and check user's registration status

**Styling issues?**
→ Clear browser cache and verify CSS file exists

---

## 💡 Pro Tips

1. **Place it high** on the page for best conversion
2. **Test as different users** (anonymous, logged in, registered)
3. **Use consistently** across all conference pages
4. **Customize colors** in CSS to match your brand
5. **Monitor user behavior** to optimize placement

---

## 📖 Full Documentation

For detailed information, see: **CONFERENCE_REGISTRATION_WIDGET_GUIDE.md**

---

**Ready to Use!** The widget is now available in Layout Builder. 🎉
