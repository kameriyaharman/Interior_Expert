import TabsLayout from '../../components/TabsLayout';

export default function CustomerTabs() {
  return (
    <TabsLayout
      app="customer"
      tabs={[
        { name: 'home', title: 'Home', icon: '🏠' },
        { name: 'designs', title: 'Designs', icon: '🖼' },
        { name: 'project', title: 'My Project', icon: '📁' },
        { name: 'payments', title: 'Payments', icon: '💳' },
        { name: 'profile', title: 'Profile', icon: '👤' },
      ]}
    />
  );
}
