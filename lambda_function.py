"""
BrewHaven Coffee — Lambda Order Processor
==========================================
Triggered by SQS. Publishes order notification to SNS → email to barista.

Environment variables required:
  SNS_TOPIC_ARN  → arn:aws:sns:ap-south-1:100908260021:brewhaven-orders-topic
"""

import boto3, json, os, logging
from datetime import datetime

logger = logging.getLogger()
logger.setLevel(logging.INFO)

ITEM_LABELS = {
    'flat_white': 'Flat White', 'cold_brew_caramel': 'Salted Caramel Cold Brew',
    'oat_latte': 'Oat Latte', 'butter_croissant': 'Butter Croissant',
    'banana_bread': 'Banana Bread', 'cappuccino': 'Cappuccino',
    'cortado': 'Cortado', 'americano': 'Americano',
    'matcha_oat_latte': 'Matcha Oat Latte', 'masala_chai_latte': 'Masala Chai Latte',
    'hot_chocolate': 'Hot Chocolate', 'cold_brew': 'Cold Brew',
    'almond_croissant': 'Almond Croissant', 'avocado_toast': 'Avocado Toast',
    'granola_bowl': 'Granola Bowl',
}

def lambda_handler(event, context):
    sns = boto3.client('sns', region_name=os.environ.get('AWS_REGION', 'ap-south-1'))

    # SQS sends a Records array — handle both SQS trigger and direct test invoke
    records = event.get('Records', [event])

    for record in records:
        body  = record.get('body', json.dumps(record))
        order = json.loads(body) if isinstance(body, str) else body

        logger.info(json.dumps({
            'event':     'order_received',
            'order_ref': order.get('order_ref'),
        }))

        order_ref  = order.get('order_ref', 'N/A')
        name       = order.get('name', 'N/A')
        email      = order.get('email', 'N/A')
        phone      = order.get('phone', 'N/A')
        items      = order.get('items', [])
        milk       = order.get('milk', 'whole').title()
        size       = order.get('size', 'medium').title()
        notes      = order.get('notes', '').strip()
        total      = order.get('total_fmt', 'N/A')
        timestamp  = datetime.now().strftime('%d %b %Y at %H:%M')

        item_names = [ITEM_LABELS.get(i, i.replace('_', ' ').title()) for i in items]

        # Build the notification message
        message = (
            f"NEW BREWHAVEN ORDER\n"
            f"{'='*36}\n"
            f"Ref:    {order_ref}\n"
            f"Time:   {timestamp}\n"
            f"{'='*36}\n"
            f"CUSTOMER\n"
            f"Name:   {name}\n"
            f"Email:  {email}\n"
            f"Phone:  {phone}\n"
            f"{'='*36}\n"
            f"ITEMS\n"
        )
        for item in item_names:
            message += f"  - {item}\n"

        message += (
            f"{'='*36}\n"
            f"PREFERENCES\n"
            f"Milk:   {milk}\n"
            f"Size:   {size}\n"
        )
        if notes:
            message += f"Notes:  {notes}\n"

        message += (
            f"{'='*36}\n"
            f"TOTAL:  {total}\n"
            f"{'='*36}\n"
            f"BrewHaven Coffee\n"
            f"12 Roast Lane, London EC1A 1BB"
        )

        try:
            topic_arn = os.environ.get('SNS_TOPIC_ARN')
            if not topic_arn:
                logger.error('SNS_TOPIC_ARN environment variable not set')
                continue

            response = sns.publish(
                TopicArn=topic_arn,
                Subject=f'New Order {order_ref} — {name} — {total}',
                Message=message,
            )

            logger.info(json.dumps({
                'event':      'sns_published',
                'order_ref':  order_ref,
                'message_id': response.get('MessageId'),
            }))

        except Exception as e:
            logger.error(f'SNS publish failed: {str(e)}')
            raise  # re-raise so SQS retries the message

    return {'statusCode': 200, 'body': 'OK'}
