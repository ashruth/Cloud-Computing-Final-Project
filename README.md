# MAC5013 Final Project: Architecture Revision on AWS

Ashlyn Ruth Cutinha | d = 9 | N = 130 users | B = USD 145 per month | us-east-1

This repository rebuilds the web tier of the Example Social Research Organization website: a PHP site behind an Application Load Balancer, with a private RDS MySQL database.

## Results

| 10 minutes, 130 users | Before | After | Target |
| --- | --- | --- | --- |
| p95 response time | 2,730 ms | 4.94 ms | 800 ms or less |
| Failed requests | 73.35% | 0.001% | Under 1% |
| Monthly cost | USD 94.59 | USD 107.67 | USD 145 or less |

[Final AWS Pricing Calculator estimate](https://calculator.aws/#/estimate?id=ab40306af5d1978189f64e180fcb4463ed28ce2a)

## Files

| Path | Contents |
| --- | --- |
| `web-tier.yaml` | CloudFormation template: launch template, Auto Scaling group and CPU scaling policy |
| `app/` | PHP files I changed, and an example settings file |
| `policies/` | Log bucket policy, and the least-privilege policy (designed, not deployed) |
| `load-tests/` | k6 script and raw results |
| `screenshots/` | Evidence, named by what each image shows |

## How to deploy

### 1. Build the base (AWS Academy Capstone lab)

1. Start the lab in us-east-1. It provides the VPC, subnets, security groups, launch template and IAM role.
2. Create an RDS MySQL database: `db.t3.micro`, 20 GB, Single-AZ, encrypted, no public access, initial database name `countries`, password managed in Secrets Manager.
3. Create a target group (HTTP 80) and an internet-facing Application Load Balancer in the public subnets.
4. Create an Auto Scaling group from the lab's launch template in the private subnets, and attach the target group.
5. Connect to a web server with Session Manager and import the data:

   ```bash
   cd /tmp
   wget https://aws-tc-largeobjects.s3.us-west-2.amazonaws.com/CUR-TF-200-ACACAD-3-113230/22-lab-Capstone-project/s3/Countrydatadump.sql
   mysql -h YOUR-DB-ENDPOINT -u admin -p countries < Countrydatadump.sql
   ```

### 2. Make the server image

1. On one web server, copy `app/get-parameters.php` and `app/query2.php` to `/var/www/html/`.
2. Copy `app/app-config.example.php` to `/var/www/app-config.php` and fill in the database endpoint and secret name.
3. Fix the life expectancy page, which read its login from an empty session:

   ```bash
   sudo sed -i -E 's/\$_SESSION\[.(ep|un|pw|db).\]/$\1/g' /var/www/html/lifeexpectancy.php
   ```

4. Check the cache. The first line should say `MISS` and the second `HIT`:

   ```bash
   for i in 1 2; do curl -s -D - -o /dev/null -d selection=Q1 http://localhost/query2.php | grep X-Cache; done
   ```

5. Create an image (AMI) from **that same server**.

### 3. Deploy the stack

In CloudFormation, create a stack from `web-tier.yaml` with these parameters:

| Parameter | Value |
| --- | --- |
| `AmiId` | The image from step 2 |
| `PrivateSubnets` | The two private web subnets |
| `WebSecurityGroup` | `Inventory-App` |
| `TargetGroupArn` | ARN of the target group (not the load balancer) |
| `InstanceProfile` | `Inventory-App-Role` |
| `DbEndpoint` | RDS endpoint |
| `SecretName` | Name of the RDS-managed secret |
| `OwnerName` | Your name |
| `CpuTarget` | `60` |

When both new servers are healthy, delete the old Auto Scaling group.

### 4. Check that the right code is running

Run this on every new server. It should print `2`:

```bash
grep -c X-Cache /var/www/html/query2.php
```

### 5. Update the servers later

The lab blocks `autoscaling:SuspendProcesses`, so rolling updates are not automatic. Update the stack, then terminate the old servers one at a time, waiting for two healthy servers each time.

## Run the load test

```bash
k6 run --summary-export=after.json test.js | tee after.txt
```

## Restore the database

1. Restore the database to a point in time under a new name.
2. Update the stack's `DbEndpoint` to the restored endpoint, and replace the servers.
3. Run a query on the website.

My timed test: RTO 31 min 10 s, RPO 3 min 6 s.

## Known limits

- Scaling took about five minutes from the start of the load, which is borderline against the target.
- CloudFront reaches the load balancer over HTTP.
- The database is Single-AZ.

## Use of generative AI

Claude (Anthropic) helped with setup guidance, the CloudFormation template, the PHP changes, the k6 script, troubleshooting, the architecture diagrams, and drafting the report, video script and this README. The test results come from my own AWS lab account.
