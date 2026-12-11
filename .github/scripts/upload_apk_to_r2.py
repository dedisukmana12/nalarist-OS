#!/usr/bin/env python3
"""
Upload the three release APKs produced by Android Build CI to Cloudflare R2.

Expects env vars:
  R2_ACCOUNT_ID, R2_ACCESS_KEY_ID, R2_SECRET_ACCESS_KEY, R2_BUCKET_NAME
  TENANT_CODE, VERSION_NAME

APKs are stored at:
  builds/{tenant_code}/{role}/{version_name}/nos-{role}-{tenant_code}-{version_name}.apk

After each successful upload prints:
  APK_URL_{ROLE_UPPER}=builds/{tenant_code}/{role}/{version_name}/nos-{role}-{tenant_code}-{version_name}.apk

Exits with code 1 if any upload fails.
"""

import os
import sys
import pathlib
import boto3
from botocore.config import Config


def main() -> int:
    account_id   = os.environ["R2_ACCOUNT_ID"]
    access_key   = os.environ["R2_ACCESS_KEY_ID"]
    secret_key   = os.environ["R2_SECRET_ACCESS_KEY"]
    bucket       = os.environ["R2_BUCKET_NAME"]
    tenant_code  = os.environ["TENANT_CODE"]
    version_name = os.environ["VERSION_NAME"]

    endpoint_url = f"https://{account_id}.r2.cloudflarestorage.com"

    s3 = boto3.client(
        "s3",
        endpoint_url=endpoint_url,
        aws_access_key_id=access_key,
        aws_secret_access_key=secret_key,
        config=Config(signature_version="s3v4"),
        region_name="auto",
    )

    apk_map = {
        "siswa":    pathlib.Path("android/app-siswa/build/outputs/apk/release/app-siswa-release.apk"),
        "guru":     pathlib.Path("android/app-guru/build/outputs/apk/release/app-guru-release.apk"),
        "orangtua": pathlib.Path("android/app-orangtua/build/outputs/apk/release/app-orangtua-release.apk"),
    }

    success = True
    for role, apk_path in apk_map.items():
        if not apk_path.exists():
            print(f"[ERROR] APK not found: {apk_path}", file=sys.stderr)
            success = False
            continue

        # R2 path: builds/{tenant_code}/{role}/{version_name}/nos-{role}-{tenant_code}-{version_name}.apk
        dest_filename = f"nos-{role}-{tenant_code}-{version_name}.apk"
        key = f"builds/{tenant_code}/{role}/{version_name}/{dest_filename}"
        print(f"Uploading {apk_path} -> s3://{bucket}/{key}")
        try:
            s3.upload_file(
                str(apk_path),
                bucket,
                key,
                ExtraArgs={"ContentType": "application/vnd.android.package-archive"},
            )
            print(f"  OK: {key}")
            # Print machine-readable output for CI step capture
            print(f"APK_URL_{role.upper()}={key}")
        except Exception as exc:
            print(f"[ERROR] Upload failed for role={role}: {exc}", file=sys.stderr)
            success = False

    if not success:
        print("[ERROR] One or more APK uploads failed.", file=sys.stderr)
        return 1

    return 0


if __name__ == "__main__":
    sys.exit(main())
