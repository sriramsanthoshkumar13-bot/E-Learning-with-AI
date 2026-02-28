# 🚀 Deployment Guide (InfinityFree)

Follow these steps to host your portal online.

## 1. Prepare Database
1. Log in to [InfinityFree](https://www.infinityfree.com/).
2. Go to **MySQL Databases** and create one.
3. Open **phpMyAdmin** and import `database.sql` from your project folder.

## 2. Upload Files
1. Open the **Online File Manager** in your cPanel.
2. Go into the `htdocs` folder.
3. Upload all files from your local `tn_education_portal` folder.
   - ⚠️ **Skip these folders:** `.git`, `.venv`, `.vscode`.
   - ⚠️ **Note:** If you use an FTP client like FileZilla, it's much faster.

## 3. Configure `.env`
1. In the `htdocs` folder on the server, find your uploaded `.env` file (or rename `.env.example` to `.env`).
2. Update it with the **DB Host**, **DB Name**, and **DB User** shown in your InfinityFree MySQL Databases section.
3. Update `APP_URL` and `GOOGLE_REDIRECT_URI` to your new InfinityFree domain.

## 4. Google Cloud Console (Optional)
1. Go to your [Google Cloud Console](https://console.cloud.google.com/).
2. Add your new InfinityFree URL to the **Authorized JavaScript origins** and **Authorized redirect URIs**.

---
Need help? Just ask!
