import TabsLayout from '../../components/TabsLayout';

export default function OwnerTabs() {
  return (
    <TabsLayout
      app="owner"
      tabs={[
        { name: 'dashboard', title: 'Home', icon: '▦' },
        { name: 'leads', title: 'Leads', icon: '📞' },
        { name: 'quotes', title: 'Quotes', icon: '🧾' },
        { name: 'projects', title: 'Projects', icon: '📁' },
        { name: 'money', title: 'Money', icon: '💰' },
      ]}
    />
  );
}
